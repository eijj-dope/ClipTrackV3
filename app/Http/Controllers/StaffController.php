<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Appointment;
use App\Models\Staff;
use App\Models\StaffAbsence;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

// Module 4: barbers, working hours, which services each barber performs, and the days a barber is absent.
class StaffController extends Controller
{
    private function row(Staff $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'start' => substr($s->work_start, 0, 5),
            'end' => substr($s->work_end, 0, 5),
            'days' => $s->workDays(),
            'services' => $s->services->pluck('id')->values(),
        ];
    }

    // Public: the landing page and booking form show barbers, their hours, and their services.
    public function index()
    {
        return response()->json(Staff::with('services')->where('active', true)->orderBy('id')->get()->map(fn ($s) => $this->row($s))->values());
    }

    // Admin: change hours, working days, and assigned services.
    public function update(Request $request, $id)
    {
        $s = Staff::find($id);
        if (!$s) {
            return response()->json(['error' => 'Barber not found.'], 404);
        }
        $v = Validator::make($request->all(), [
            'start' => 'required|date_format:H:i',
            'end' => 'required|date_format:H:i|after:start',
            'days' => 'array',
            'days.*' => 'integer|between:0,6',
            'services' => 'array',
            'services.*' => 'integer|exists:services,id',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => $v->errors()->first()], 422);
        }
        $s->update([
            'work_start' => $request->start,
            'work_end' => $request->end,
            'work_days' => implode(',', array_unique($request->input('days', []))),
        ]);
        $s->services()->sync($request->input('services', []));
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' updated staff hours and services for ' . $s->name);
        return response()->json($this->row($s->load('services')));
    }

    // Admin: upcoming absences of all barbers (today and later).
    public function absences()
    {
        $rows = StaffAbsence::where('absent_date', '>=', Carbon::today()->toDateString())
            ->orderBy('absent_date')->get()
            ->map(fn ($a) => ['id' => $a->id, 'staffId' => $a->staff_id, 'date' => $a->absent_date, 'reason' => $a->reason]);
        return response()->json($rows->values());
    }

    // Admin: mark a barber absent for one date or a range of dates ({from, to?, reason?}).
    // Existing bookings are NOT cancelled: they are counted and returned so staff can reschedule them.
    public function addAbsence(Request $request, $id)
    {
        $s = Staff::find($id);
        if (!$s) {
            return response()->json(['error' => 'Barber not found.'], 404);
        }
        $v = Validator::make($request->all(), [
            'from' => 'required|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'reason' => 'nullable|string|max:120',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => $v->errors()->first()], 422);
        }
        $from = Carbon::parse($request->from);
        $to = Carbon::parse($request->input('to', $request->from));
        if ($from->lt(Carbon::today())) {
            return response()->json(['error' => 'Choose today or a later date.'], 422);
        }
        if ($from->diffInDays($to) > 60) {
            return response()->json(['error' => 'Choose a period of 61 days or less.'], 422);
        }

        $dates = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $dates[] = $d->toDateString();
            StaffAbsence::firstOrCreate(
                ['staff_id' => $s->id, 'absent_date' => $d->toDateString()],
                ['reason' => trim((string) $request->reason) ?: null]
            );
        }
        $affected = Appointment::where('staff_id', $s->id)->whereIn('appt_date', $dates)
            ->whereIn('status', ['pending', 'confirmed'])->count();

        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' marked ' . $s->name . ' absent: ' . $from->toDateString() . ($to->eq($from) ? '' : ' to ' . $to->toDateString()));
        return response()->json(['ok' => true, 'days' => count($dates), 'affected' => $affected]);
    }

    // Admin: remove an absence (the barber can be booked on that date again).
    public function removeAbsence($id)
    {
        $a = StaffAbsence::with('staff')->find($id);
        if (!$a) {
            return response()->json(['error' => 'Absence not found.'], 404);
        }
        $name = $a->staff->name ?? 'barber';
        $date = $a->absent_date;
        $a->delete();
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' removed the absence of ' . $name . ' on ' . $date);
        return response()->json(['ok' => true]);
    }
}
