<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = ['actor', 'action_text'];

    // Kinds of activity shown in the Activity log filter. The kind is worked out from the wording, so old entries get one too.
    public const TYPES = [
        'appointments' => 'Appointments and payments',
        'account' => 'Logins and accounts',
        'staff' => 'Staff and schedule',
        'services' => 'Services and prices',
        'website' => 'Website',
        'gallery' => 'Gallery',
        'feedback' => 'Feedback',
        'messages' => 'Messages',
        'other' => 'Other',
    ];

    public static function typeOf(string $text): string
    {
        $t = [
            'appointments' => '/appointment|walk-in|booking|downpayment/i',
            'feedback' => '/feedback/i',
            'gallery' => '/gallery/i',
            'website' => '/website/i',
            'staff' => '/absent|absence|staff hours/i',
            'services' => '/\bservice\b/i',
            'messages' => '/test (sms|email)/i',
            'account' => '/password|logged|face and id|recovery email|failed|check for/i',
        ];
        foreach ($t as $type => $re) {
            if (preg_match($re, $text)) {
                return $type;
            }
        }
        return 'other';
    }

    // AuditLog::record('Migs', 'Migs marked Appointment #12 as completed');
    public static function record(string $actor, string $text): void
    {
        static::create(['actor' => $actor, 'action_text' => $text]);
    }
}
