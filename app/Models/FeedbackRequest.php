<?php

namespace App\Models;

use App\Support\Notifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FeedbackRequest extends Model
{
    protected $fillable = ['appointment_id', 'token'];

    public const VALID_DAYS = 60;   // how long the link in the email works

    // Called when a visit is marked completed. Emails the client a link to leave feedback (once per visit).
    // Returns 'sent', 'already' (asked before, or they already answered) or 'no-contact' (no email/phone to reach them).
    public static function requestFor(Appointment $a): string
    {
        $a->loadMissing('client');
        $c = $a->client;
        $canEmail = config('clipshop.notify.email') && !empty($c?->email);
        $canSms = config('clipshop.notify.sms') && !empty($c?->contact);
        if (!$canEmail && !$canSms) {
            return 'no-contact';
        }
        if (Feedback::where('appointment_id', $a->id)->exists()) {
            return 'already';
        }
        $req = static::firstOrCreate(['appointment_id' => $a->id], ['token' => Str::random(40)]);
        if (!$req->wasRecentlyCreated) {
            return 'already';
        }
        Notifier::send($a, 'feedback');
        return 'sent';
    }
}
