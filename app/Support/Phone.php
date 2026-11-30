<?php

namespace App\Support;

class Phone
{
    // +63 917 123 4567 or 0917-123-4567  ->  09171234567
    public static function norm(?string $v): string
    {
        $d = preg_replace('/[^\d+]/', '', (string) $v);
        if (str_starts_with($d, '+63')) {
            $d = '0' . substr($d, 3);
        } elseif (str_starts_with($d, '63') && strlen($d) === 12) {
            $d = '0' . substr($d, 2);
        }
        return $d;
    }

    // 0917-123-4567  ->  +639171234567  (international format, what TextBee likes best)
    public static function e164(?string $v): string
    {
        $d = preg_replace('/[^\d+]/', '', (string) $v);
        if (str_starts_with($d, '+')) {
            return $d;
        }
        if (str_starts_with($d, '09') && strlen($d) === 11) {
            return '+63' . substr($d, 1);
        }
        if (str_starts_with($d, '63') && strlen($d) === 12) {
            return '+' . $d;
        }
        if (str_starts_with($d, '9') && strlen($d) === 10) {
            return '+63' . $d;
        }
        return $d; // unknown format: pass it on as typed
    }

    public static function valid(?string $v): bool
    {
        return (bool) preg_match('/^09\d{9}$/', self::norm($v));
    }
}
