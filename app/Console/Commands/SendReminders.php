<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Support\Notifier;
use Carbon\Carbon;
use Illuminate\Console\Command;

// Sends a reminder text and email for every CONFIRMED appointment tomorrow.
// Run by hand:   php artisan appointments:remind
// Run daily:     php artisan schedule:work   (see routes/console.php for the time)
class SendReminders extends Command
{
    protected $signature = 'appointments:remind {--date= : Day to remind, like 2026-10-21 (default: tomorrow)}';

    protected $description = 'Send reminders for confirmed appointments tomorrow';

    public function handle(): int
    {
        $date = $this->option('date') ?: Carbon::tomorrow()->toDateString();

        $rows = Appointment::with(['client', 'service', 'staff'])
            ->where('appt_date', $date)
            ->where('status', 'confirmed')
            ->whereNull('reminder_sent_at')
            ->get();

        foreach ($rows as $a) {
            Notifier::send($a, 'reminder');
            $a->update(['reminder_sent_at' => now()]);
        }

        $this->info('Reminders sent for ' . $rows->count() . ' appointment(s) on ' . $date . '.');
        return self::SUCCESS;
    }
}
