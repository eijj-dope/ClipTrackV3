<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\ShopClosure;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

// Module: days the whole shop is closed. While a date is closed, nobody can book it (see Availability::isClosed).
class ClosureController extends Controller
{
    // Public: upcoming closed dates (the booking page tells people about them).
    public function index()
    {
        $rows = ShopClosure::where('closed_date', '>=', Carbon::today()->toDateString())
            ->orderBy('closed_date')->get()
            ->map(fn ($c) => ['id' => $c->id, 'date' => $c->closed_date, 'reason' => $c->reason]);
        return response()->json($rows->values());
    }

    // Admin: close the shop on one date or a range of dates ({from, to?, reason?}).
    // Bookings already on those dates are NOT cancelled: they are counted so the staff can reschedule or cancel them.
    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'from' => 'required|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'reason' => 'nullable|string|max:60',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => $v->errors()->first()], 422);
        }
        $from = Carbon::parse($request->from);
        $to = Carbon::parse($request->input('to', $request->from));
        if ($from->lt(Carbon::today())) {
            return response()->json(['error' => 'Choose today or a later date.'], 422);
        }
        if ($from->diffInDays($to) > 90) {
            return response()->json(['error' => 'Choose a period of 91 days or less.'], 422);
        }

        $dates = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $dates[] = $d->toDateString();
            ShopClosure::firstOrCreate(
                ['closed_date' => $d->toDateString()],
                ['reason' => trim((string) $request->reason) ?: null]
            );
        }
        $affected = Appointment::whereIn('appt_date', $dates)->whereIn('status', ['pending', 'confirmed'])->count();

        $who = Auth::user()->full_name;
        $label = $from->toDateString() . ($to->eq($from) ? '' : ' to ' . $to->toDateString());
        AuditLog::record($who, $who . ' closed the shop on ' . $label . (trim((string) $request->reason) ? ' (' . trim($request->reason) . ')' : ''));
        return response()->json(['ok' => true, 'days' => count($dates), 'affected' => $affected]);
    }

    // Admin: open the shop again on that date.
    public function destroy($id)
    {
        $c = ShopClosure::find($id);
        if (!$c) {
            return response()->json(['error' => 'Closed date not found.'], 404);
        }
        $date = $c->closed_date;
        $c->delete();
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' opened the shop again on ' . $date);
        return response()->json(['ok' => true]);
    }
}
