<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\SiteSetting;

/**
 * GCash downpayment settings and rules.
 * The admin sets the GCash number, account name and amount on the Website page (Downpayment section).
 * Fallback: GCASH_NUMBER, GCASH_NAME and DOWNPAYMENT_AMOUNT in .env.
 * No GCash number or an amount of 0 = downpayment switched off (bookings are confirmed the old way).
 * The QR picture is the file public/images/gcash-qr.png (put your own GCash QR there).
 */
class Deposit
{
    public const QR_FILE = 'images/gcash-qr.png';

    public static function settings(): array
    {
        $o = [];
        try {
            $o = SiteSetting::overrides();
        } catch (\Throwable $e) {
            // table not migrated yet
        }
        $number = preg_replace('/\D/', '', (string) ($o['gcashNumber'] ?? env('GCASH_NUMBER', '')));
        $name = trim((string) ($o['gcashName'] ?? env('GCASH_NAME', '')));
        $amount = (float) preg_replace('/[^\d.]/', '', (string) ($o['downpayment'] ?? env('DOWNPAYMENT_AMOUNT', 0)));

        return ['number' => $number, 'name' => $name, 'amount' => $amount];
    }

    public static function enabled(): bool
    {
        $s = self::settings();
        return $s['number'] !== '' && $s['amount'] > 0;
    }

    public static function qrPath(): ?string
    {
        $p = public_path(self::QR_FILE);
        return is_file($p) ? $p : null;
    }

    // What the client needs to pay: used by the booking-done screen and the emails. null when downpayment is off.
    public static function instructions(): ?array
    {
        if (!self::enabled()) {
            return null;
        }
        $s = self::settings();
        return [
            'amount' => $s['amount'],
            'number' => $s['number'],
            'name' => $s['name'],
            'qrUrl' => self::qrPath() ? url('/' . self::QR_FILE) : null,
        ];
    }

    // Online booking that still owes its downpayment.
    public static function isUnpaid(Appointment $a): bool
    {
        return (float) $a->deposit_amount > 0 && $a->deposit_paid_at === null;
    }
}
