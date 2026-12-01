<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\ShopClosure;
use App\Models\Staff;
use App\Models\StaffAbsence;
use Carbon\Carbon;

/**
 * The scheduling brain of ClipTrack: which time slots are open, and is a barber free at a given time.
 * Appointments are measured in minutes since midnight (09:30 = 570).
 */
class Availability
{
    // Statuses that occupy a barber's time. Cancelled and no-show free the slot again.
    public const BLOCKING = ['pending', 'confirmed', 'completed'];

    public static function toMin(string $t): int
    {
        $p = explode(':', $t);
        return ((int) $p[0]) * 60 + ((int) ($p[1] ?? 0));
    }

    public static function fromMin(int $m): string
    {
        return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }

    // Is this barber working on that day, and does the whole service fit inside their hours?
    public static function withinHours(Staff $staff, string $date, int $start, int $duration): bool
    {
        $dow = Carbon::parse($date)->dayOfWeek; // 0 = Sunday ... 6 = Saturday
        if (!in_array($dow, $staff->workDays(), true)) {
            return false;
        }
        return $start >= self::toMin($staff->work_start)
            && $start + $duration <= self::toMin($staff->work_end);
    }

    // Double-booking check: does [start, start + duration) overlap an existing appointment of this barber?
    public static function isFree(int $staffId, string $date, int $start, int $duration, ?int $ignoreId = null): bool
    {
        $rows = Appointment::with('service')
            ->where('staff_id', $staffId)
            ->where('appt_date', $date)
            ->whereIn('status', self::BLOCKING)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($rows as $a) {
            $s = self::toMin($a->appt_time);
            $e = $s + (int) $a->service->duration_min;
            if ($start < $e && $s < $start + $duration) {
                return false;
            }
        }
        return true;
    }

    // Is the whole shop closed on this date (holiday etc.)? Nobody can book a closed date.
    public static function isClosed(string $date): bool
    {
        return ShopClosure::where('closed_date', $date)->exists();
    }

    // Ids of barbers marked absent on this date.
    public static function absentIds(string $date): array
    {
        return StaffAbsence::where('absent_date', $date)->pluck('staff_id')->map(fn ($i) => (int) $i)->all();
    }

    /**
     * Can THIS barber take a booking at this time? All four rules in one place:
     *   1. active and performs the service
     *   2. not marked absent on that date
     *   3. not on their day off, and the whole service fits inside their hours (withinHours)
     *   4. no overlapping appointment at that time (isFree)
     */
    public static function canTake(Staff $staff, int $serviceId, string $date, int $start, int $duration, ?int $ignoreId = null, ?array $absent = null): bool
    {
        if (!$staff->active) {
            return false;
        }
        $absent = $absent ?? self::absentIds($date);
        if (in_array((int) $staff->id, $absent, true)) {
            return false;
        }
        if (!$staff->services()->where('services.id', $serviceId)->exists()) {
            return false;
        }
        return self::withinHours($staff, $date, $start, $duration)
            && self::isFree($staff->id, $date, $start, $duration, $ignoreId);
    }

    /**
     * Picks a barber for a booking at random among everyone who can take it (see canTake).
     * Call this INSIDE a database transaction: each candidate row is locked and re-checked, so two people
     * cannot be given the same barber at the same moment.
     * $preferId (used when rescheduling) is tried first, so a client keeps their barber when that barber is still free.
     */
    public static function pickBarber(int $serviceId, string $date, int $start, int $duration, ?int $ignoreId = null, ?int $preferId = null): ?Staff
    {
        if (self::isClosed($date)) {
            return null;
        }
        $absent = self::absentIds($date);
        $ids = Staff::where('active', true)->pluck('id')->shuffle()->values();   // random order
        if ($preferId !== null) {
            $ids = $ids->reject(fn ($i) => (int) $i === $preferId)->prepend($preferId)->values();
        }
        foreach ($ids as $id) {
            $staff = Staff::lockForUpdate()->find($id);
            if ($staff && self::canTake($staff, $serviceId, $date, $start, $duration, $ignoreId, $absent)) {
                return $staff;
            }
        }
        return null;
    }

    /**
     * Open start times (every 30 minutes) for a service on a date: a time is listed when at least one barber can take it.
     * Returns [['time' => '10:00'], ...]. The barber is chosen later, at random, when the booking is saved.
     */
    public static function slots($serviceId, string $date, bool $allowPast = false, ?int $ignoreId = null): array
    {
        if (self::isClosed($date)) {
            return [];
        }
        $service = Service::where('active', true)->find($serviceId);
        if (!$service) {
            return [];
        }
        $duration = (int) $service->duration_min;
        $absent = self::absentIds($date);

        $pool = Staff::with('services')->where('active', true)->orderBy('id')->get()
            ->filter(fn ($s) => !in_array((int) $s->id, $absent, true) && $s->services->contains('id', $service->id));

        $now = Carbon::now();
        $isToday = $date === $now->toDateString();
        $nowMin = $now->hour * 60 + $now->minute;

        $open = [];
        foreach ($pool as $s) {
            for ($m = self::toMin($s->work_start); $m + $duration <= self::toMin($s->work_end); $m += 30) {
                $key = self::fromMin($m);
                if (isset($open[$key])) {
                    continue;
                }
                if ($isToday && !$allowPast && $m <= $nowMin) {
                    continue;
                }
                if (!self::withinHours($s, $date, $m, $duration)) {
                    continue;
                }
                if (self::isFree($s->id, $date, $m, $duration, $ignoreId)) {
                    $open[$key] = true;
                }
            }
        }
        ksort($open);

        return array_map(fn ($t) => ['time' => $t], array_keys($open));
    }
}
