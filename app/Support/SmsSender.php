<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sends one text message. Which provider is used is set by SMS_DRIVER in .env:
 *   log        = nothing is sent, the text is written to storage/logs/laravel.log (default)
 *   semaphore  = sent through Semaphore (https://semaphore.co), a Philippine SMS gateway
 *
 * To add another provider (Movider, iTexMo...), add another "if ($driver === '...')" block below.
 * Returns ['status' => 'sent' | 'logged' | 'failed' | 'skipped', 'error' => text or null]
 */
class SmsSender
{
    public static function send(string $number, string $message): array
    {
        $to = Phone::norm($number);
        if ($to === '') {
            return ['status' => 'skipped', 'error' => 'No phone number.'];
        }

        $driver = strtolower((string) config('clipshop.sms.driver', 'log'));

        if ($driver === 'semaphore') {
            $key = (string) config('clipshop.sms.semaphore_key');
            if ($key === '') {
                return ['status' => 'failed', 'error' => 'SEMAPHORE_API_KEY is not set in .env'];
            }
            $payload = ['apikey' => $key, 'number' => $to, 'message' => $message];
            $sender = trim((string) config('clipshop.sms.sender'));
            if ($sender !== '') {
                $payload['sendername'] = $sender; // leave out to use Semaphore's default sender name
            }
            $res = Http::asForm()->timeout(15)->post('https://api.semaphore.co/api/v4/messages', $payload);
            if ($res->successful()) {
                return ['status' => 'sent', 'error' => null];
            }
            return ['status' => 'failed', 'error' => Str::limit('Semaphore answered ' . $res->status() . ': ' . $res->body(), 240)];
        }

        if ($driver === 'textbee') {
            $key = (string) config('clipshop.sms.textbee_key');
            if ($key === '') {
                return ['status' => 'failed', 'error' => 'TEXTBEE_API_KEY is not set in .env'];
            }

            // Ensure E.164 format (+639...) if Phone::norm() returns 09... or 639...
            if (str_starts_with($to, '09')) {
                $to = '+63' . substr($to, 1);
            } elseif (str_starts_with($to, '63')) {
                $to = '+' . $to;
            }

            $payload = [
                'recipients' => [$to],
                'message'    => $message,
            ];

            $deviceId = trim((string) config('clipshop.sms.textbee_device_id'));
            if ($deviceId !== '') {
                $payload['deviceId'] = $deviceId;
            }

            $res = Http::withHeaders(['x-api-key' => $key])
                ->acceptJson()
                ->timeout(15)
                ->post('https://api.textbee.dev/api/v1/gateway/send-sms', $payload);

            if ($res->successful()) {
                return ['status' => 'sent', 'error' => null];
            }

            return ['status' => 'failed', 'error' => Str::limit('TextBee answered ' . $res->status() . ': ' . $res->body(), 240)];
        }

        // Default: log mode
        Log::info('[SMS log mode, not really sent] to ' . $to . ': ' . $message);
        return ['status' => 'logged', 'error' => null];
    }
}
