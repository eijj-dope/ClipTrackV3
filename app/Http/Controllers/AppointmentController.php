<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Service;
use App\Models\Staff;
use App\Support\Availability;
use App\Support\Deposit;
use App\Support\Notifier;
use App\Support\Phone;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

// Modules 2 and 3: public booking, walk-ins, and appointment management.
class AppointmentController extends Controller
{
    private function row(Appointment $a): array
    {
        return [
            'id' => $a->id,
            'clientId' => $a->client_id,
            'serviceId' => $a->service_id,
            'staffId' => $a->staff_id,
            'date' => $a->appt_date,
            'time' => substr($a->appt_time, 0, 5),
            'status' => $a->status,
            'source' => $a->source,
            'clientName' => $a->client->name ?? '',
            'contact' => $a->client->contact ?? '',
            'email' => $a->client->email ?? '',
            'serviceName' => $a->service->name ?? '',
            'price' => (float) ($a->service->price ?? 0),
            'duration' => (int) ($a->service->duration_min ?? 0),
            'staffName' => $a->staff->name ?? '',
            'depositAmount' => (float) ($a->deposit_amount ?? 0),
            'depositPaid' => $a->deposit_paid_at !== null,
            'depositRef' => $a->deposit_ref,
            // Cancelled after the client paid: the downpayment must be sent back by GCash
            'refundDue' => $a->status === 'cancelled' && $a->deposit_paid_at !== null && $a->deposit_refunded_at === null,
            'refunded' => $a->deposit_refunded_at !== null,
            'refundRef' => $a->deposit_refund_ref,
        ];
    }

    private function fail(string $message, int $code)
    {
        return response()->json(['error' => $message], $code);
    }

    // Staff and admin: list appointments.  ?q=name&date=2026-10-12&status=pending&staffId=2
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $digits = Phone::norm($q);

        $rows = Appointment::with(['client', 'service', 'staff'])
            ->when($q !== '', function ($qb) use ($q, $digits) {
                $qb->whereHas('client', function ($c) use ($q, $digits) {
                    $c->where(function ($w) use ($q, $digits) {
                        $w->where('name', 'like', '%' . $q . '%')->orWhere('email', 'like', '%' . $q . '%');
                        if ($digits !== '') {
                            $w->orWhere('contact', 'like', '%' . $digits . '%');
                        }
                    });
                });
            })
            ->when($request->query('date'), fn ($qb, $d) => $qb->where('appt_date', $d))
            ->when($request->query('status'), fn ($qb, $s) => $qb->where('status', $s))
            ->when($request->query('staffId'), fn ($qb, $s) => $qb->where('staff_id', $s))
            ->orderByDesc('appt_date')->orderByDesc('appt_time')
            ->get();

        return response()->json($rows->map(fn ($a) => $this->row($a))->values());
    }

    // Public: open start times.  /api/slots?serviceId=1&date=2026-10-12
    public function slots(Request $request)
    {
        $v = Validator::make($request->query(), [
            'serviceId' => 'required|integer',
            'date' => 'required|date_format:Y-m-d',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), 422);
        }
        $date = $request->query('date');
        if ($date < Carbon::today()->toDateString()) {
            return response()->json([]);
        }
        // Only logged-in staff may see past times (for walk-ins).
        $allowPast = Auth::check() && $request->boolean('allowPast');
        $ignoreId = Auth::check() && $request->query('ignoreId') ? (int) $request->query('ignoreId') : null;

        return response()->json(Availability::slots((int) $request->query('serviceId'), $date, $allowPast, $ignoreId));
    }

    // Public: the earliest open slot in the next 8 days (shown on the landing page).
    public function nextOpen()
    {
        $services = Service::where('active', true)->orderBy('id')->get();
        for ($i = 0; $i < 8; $i++) {
            $date = Carbon::today()->addDays($i)->toDateString();
            $best = null;
            foreach ($services as $s) {
                $slots = Availability::slots($s->id, $date);
                if (!empty($slots) && ($best === null || $slots[0]['time'] < $best['time'])) {
                    $best = ['date' => $date, 'time' => $slots[0]['time'], 'serviceId' => $s->id];
                }
            }
            if ($best !== null) {
                return response()->json($best);
            }
        }
        return response()->json(null);
    }

    // Does a client with the same name, mobile number OR email still have a pending or confirmed appointment?
    private function hasOpenAppointment(array $d): bool
    {
        $name = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) ($d['name'] ?? ''))));
        $phone = Phone::norm($d['contact'] ?? '');
        $email = mb_strtolower(trim((string) ($d['email'] ?? '')));

        $ids = Client::where(function ($q) use ($name, $phone, $email) {
            if ($name !== '') {
                $q->orWhereRaw('LOWER(TRIM(name)) = ?', [$name]);
            }
            if ($phone !== '') {
                $q->orWhere('contact', $phone);
            }
            if ($email !== '') {
                $q->orWhereRaw('LOWER(TRIM(email)) = ?', [$email]);
            }
        })->pluck('id');

        return $ids->isNotEmpty()
            && Appointment::whereIn('client_id', $ids)->whereIn('status', ['pending', 'confirmed'])->exists();
    }

    /**
     * Shared by the public form and walk-ins:
     * checks the service, picks a barber AT RANDOM among the barbers who can take it (not absent, not on a day off,
     * no appointment at that time), matches or creates the client, saves.
     * Each candidate barber's row is locked during the save so two people cannot take the same slot at the same moment.
     */
    private function make(array $d, string $source, string $status, bool $allowPast): array
    {
        return DB::transaction(function () use ($d, $source, $status, $allowPast) {
            $service = Service::where('active', true)->find($d['serviceId']);
            if (!$service) {
                return ['error' => 'That service is not available.', 'code' => 422];
            }
            $duration = (int) $service->duration_min;
            $start = Availability::toMin($d['time']);

            if (!$allowPast && $d['date'] === Carbon::today()->toDateString() && $start <= Carbon::now()->hour * 60 + Carbon::now()->minute) {
                return ['error' => 'That time has already passed. Please pick a later time.', 'code' => 422];
            }

            if (Availability::isClosed($d['date'])) {
                return ['error' => 'The shop is closed on that date. Please pick another day.', 'code' => 422];
            }
            // One open booking per client: online requests are refused while the same client still has a booking
            // that is not finished (waiting for confirmation or the downpayment, or confirmed but not yet completed / no-show).
            if ($source === 'online' && $this->hasOpenAppointment($d)) {
                $phone = trim((string) config('clipshop.phone'));
                return ['error' => 'There is already an open appointment under this name, mobile number or email. Please wait until it is finished (or cancelled) before booking another one.' . ($phone !== '' ? ' You can call the shop at ' . $phone . '.' : ''), 'code' => 422];
            }
            $staff = Availability::pickBarber($service->id, $d['date'], $start, $duration);
            if (!$staff) {
                return ['error' => 'That time was just taken. Please pick another time.', 'code' => 409];
            }

            // Match a returning client by phone number (or by name when no number was given), otherwise create a profile.
            $phone = Phone::norm($d['contact'] ?? '');
            if ($phone !== '') {
                $client = Client::where('contact', $phone)->first();
            } else {
                $client = Client::whereRaw('LOWER(name) = ?', [mb_strtolower($d['name'])])->first();
            }
            $returning = (bool) $client;
            $email = trim((string) ($d['email'] ?? ''));
            if (!$client) {
                $client = Client::create(['name' => $d['name'], 'contact' => $phone !== '' ? $phone : null, 'email' => $email !== '' ? $email : null]);
            } elseif ($email !== '' && $client->email !== $email) {
                $client->update(['email' => $email]); // keep the newest email on the profile
            }
            $prev = $client->appointments()->where('status', 'completed')->count();

            $a = Appointment::create([
                'client_id' => $client->id,
                'service_id' => $service->id,
                'staff_id' => $staff->id,
                'appt_date' => $d['date'],
                'appt_time' => $d['time'],
                'status' => $status,
                'source' => $source,
                // Online requests must pay the GCash downpayment first (walk-ins never do)
                'deposit_amount' => $source === 'online' && Deposit::enabled() ? Deposit::settings()['amount'] : null,
            ]);

            return ['data' => [
                'id' => $a->id,
                'clientName' => $client->name,
                'email' => $client->email,
                'returning' => $returning,
                'prevVisits' => $prev,
                'serviceId' => $service->id,
                'staffId' => $staff->id,
                'staffName' => $staff->name,
                'date' => $d['date'],
                'time' => $d['time'],
                'status' => $status,
            ]];
        });
    }

    // Public booking form (no login): creates a PENDING online request.
    public function storePublic(Request $request)
    {
        $v = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:50', "regex:/^[\pL\s'.\-]+$/u"],
            'contact' => 'required|string|max:30',
            'email' => 'required|email|max:100',
            'serviceId' => 'required|integer',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), 422);
        }
        if (!Phone::valid($request->contact)) {
            return $this->fail('Enter a valid mobile number, like 0917 123 4567.', 422);
        }
        $date = $request->date;
        if ($date < Carbon::today()->toDateString() || $date > Carbon::today()->addDays(60)->toDateString()) {
            return $this->fail('Choose a date within the next 60 days.', 422);
        }

        $r = $this->make([
            'name' => trim($request->name),
            'contact' => $request->contact,
            'email' => $request->email,
            'serviceId' => $request->serviceId,
            'date' => $date,
            'time' => $request->time,
        ], 'online', 'pending', false);

        if (isset($r['error'])) {
            return $this->fail($r['error'], $r['code']);
        }
        $d = $r['data'];
        AuditLog::record('Public booking form', 'New online booking: Appointment #' . $d['id'] . ' for ' . $d['clientName'] . ($d['returning'] ? ' (returning client)' : ' (new client)'));
        if ($appt = Appointment::find($d['id'])) {
            Notifier::send($appt, 'received'); // text + email: "we got your request"
        }
        $d['payment'] = Deposit::enabled() ? Deposit::instructions() : null;   // shown on the thank-you screen
        return response()->json($d, 201);
    }

    // Staff and admin: add a walk-in (confirmed right away). Contact number is optional.
    public function storeWalkIn(Request $request)
    {
        $v = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:50', "regex:/^[\pL\s'.\-]+$/u"],
            'contact' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:100',
            'serviceId' => 'required|integer',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), 422);
        }
        if ($request->filled('contact') && !Phone::valid($request->contact)) {
            return $this->fail('Enter a valid mobile number or leave it blank.', 422);
        }

        $r = $this->make([
            'name' => trim($request->name),
            'contact' => (string) $request->contact,
            'email' => (string) $request->email,
            'serviceId' => $request->serviceId,
            'date' => $request->date,
            'time' => $request->time,
        ], 'walk-in', 'confirmed', true);

        if (isset($r['error'])) {
            return $this->fail($r['error'], $r['code']);
        }
        $d = $r['data'];
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' added walk-in Appointment #' . $d['id'] . ' for ' . $d['clientName']);
        return response()->json($d, 201);
    }

    // Staff and admin: confirm, complete, cancel, or mark no-show.
    public function updateStatus(Request $request, $id)
    {
        $v = Validator::make($request->all(), ['status' => 'required|in:confirmed,completed,cancelled,no-show']);
        if ($v->fails()) {
            return $this->fail('Invalid status.', 422);
        }
        $a = Appointment::find($id);
        if (!$a) {
            return $this->fail('Appointment not found.', 404);
        }
        if ($request->status === 'confirmed' && Deposit::isUnpaid($a)) {
            return $this->fail('The downpayment has not been received yet. Mark it as received first, then confirm.', 422);
        }
        $a->update(['status' => $request->status]);
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' marked Appointment #' . $a->id . ' as ' . $request->status
            . ($request->status === 'cancelled' && $a->deposit_paid_at !== null && $a->deposit_refunded_at === null ? ' (downpayment refund due)' : ''));
        if (in_array($request->status, ['confirmed', 'cancelled'], true)) {
            Notifier::send($a, $request->status); // tell the client
        }
        $extra = [];
        if ($request->status === 'completed') {
            $extra['feedback'] = \App\Models\FeedbackRequest::requestFor($a); // email the client a feedback link
        }
        return response()->json(['ok' => true, 'status' => $a->status] + $extra);
    }

    // Staff and admin: move an appointment to a new date and time (same service).
    // The same barber is kept when they can take the new time; otherwise another available barber is picked at random.
    public function reschedule(Request $request, $id)
    {
        $v = Validator::make($request->all(), [
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), 422);
        }

        $result = DB::transaction(function () use ($request, $id) {
            $a = Appointment::with('service')->find($id);
            if (!$a) {
                return ['error' => 'Appointment not found.', 'code' => 404];
            }
            $duration = (int) $a->service->duration_min;
            $start = Availability::toMin($request->time);

            if (Availability::isClosed($request->date)) {
                return ['error' => 'The shop is closed on that date. Pick another day.', 'code' => 422];
            }
            $staff = Availability::pickBarber($a->service_id, $request->date, $start, $duration, $a->id, (int) $a->staff_id);
            if (!$staff) {
                return ['error' => 'That time is not available. Pick another.', 'code' => 409];
            }
            $a->update(['appt_date' => $request->date, 'appt_time' => $request->time, 'staff_id' => $staff->id]);
            return ['a' => $a];
        });

        if (isset($result['error'])) {
            return $this->fail($result['error'], $result['code']);
        }
        $a = $result['a'];
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' rescheduled Appointment #' . $a->id . ' to ' . Carbon::parse($request->date . ' ' . $request->time)->format('D, M j, g:i A'));
        Notifier::send($a->refresh(), 'rescheduled');
        return response()->json(['ok' => true]);
    }

    // Staff and admin: record that the GCash downpayment arrived ({ref}), or take it back ({paid:false}).
    // Only a pending booking can change; after that, "Confirm" is allowed.
    public function deposit(Request $request, $id)
    {
        $a = Appointment::find($id);
        if (!$a) {
            return $this->fail('Appointment not found.', 404);
        }
        if ((float) $a->deposit_amount <= 0) {
            return $this->fail('This booking does not need a downpayment.', 422);
        }
        if ($a->status !== 'pending') {
            return $this->fail('The downpayment can only be changed while the booking is pending.', 422);
        }
        $who = Auth::user()->full_name;

        if ($request->has('paid') && !$request->boolean('paid')) {
            $a->update(['deposit_paid_at' => null, 'deposit_ref' => null]);
            AuditLog::record($who, $who . ' marked the downpayment of Appointment #' . $a->id . ' as NOT received');
            return response()->json(['ok' => true, 'depositPaid' => false]);
        }

        $v = Validator::make($request->all(), ['ref' => ['required', 'string', 'regex:/^\d{6,20}$/']]);
        if ($v->fails()) {
            return $this->fail('Enter the GCash reference number (digits only, 6 to 20 digits).', 422);
        }
        $a->update(['deposit_paid_at' => now(), 'deposit_ref' => $request->ref]);
        AuditLog::record($who, $who . ' marked the downpayment of Appointment #' . $a->id . ' as received (GCash ref ' . $request->ref . ')');
        return response()->json(['ok' => true, 'depositPaid' => true]);
    }

    // Staff and admin: the cancelled booking's downpayment was sent back by GCash ({ref} = the GCash reference of the refund).
    // The client gets an email saying so.
    public function refund(Request $request, $id)
    {
        $a = Appointment::find($id);
        if (!$a) {
            return $this->fail('Appointment not found.', 404);
        }
        if ($a->status !== 'cancelled' || $a->deposit_paid_at === null) {
            return $this->fail('There is no downpayment to refund for this booking.', 422);
        }
        if ($a->deposit_refunded_at !== null) {
            return $this->fail('This downpayment was already marked as refunded.', 422);
        }
        $v = Validator::make($request->all(), ['ref' => ['required', 'string', 'regex:/^\d{6,20}$/']]);
        if ($v->fails()) {
            return $this->fail('Enter the GCash reference number of the refund (digits only, 6 to 20 digits).', 422);
        }
        $a->update(['deposit_refunded_at' => now(), 'deposit_refund_ref' => $request->ref]);
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' refunded the downpayment of Appointment #' . $a->id . ' (GCash ref ' . $request->ref . ')');
        Notifier::send($a, 'refunded');
        return response()->json(['ok' => true]);
    }
}
