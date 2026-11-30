<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sends one text message. Which provider is used is set by SMS_DRIVER in .env:
 *   log        = nothing is sent, the text is written to storage/logs/laravel.log (default)
 *   semaphore  = sent through Semaphore (https://semaphore.co), a Philippine SMS gateway
 *   textbee    = sent through TextBee (https://textbee.dev): YOUR OWN Android phone sends the text from its SIM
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
            return self::textbee($to, $message);
        }

        // Default: log mode
        Log::info('[SMS log mode, not really sent] to ' . $to . ': ' . $message);
        return ['status' => 'logged', 'error' => null];
    }

    // TextBee: POST {base}/gateway/send-sms   header x-api-key   body {recipients: ["+63..."], message, deviceId?, simSlotIndex?}
    // "sent" here means TextBee ACCEPTED the text and queued it for the phone. The phone must be on and online to send it.
    private static function textbee(string $to, string $message): array
    {
        $key = trim((string) config('clipshop.sms.textbee_key'));
        if ($key === '') {
            return ['status' => 'failed', 'error' => 'TEXTBEE_API_KEY is not set in .env'];
        }
        $base = rtrim(trim((string) config('clipshop.sms.textbee_url')) ?: 'https://api.textbee.dev/api/v1', '/');
        $payload = ['recipients' => [Phone::e164($to)], 'message' => self::plain($message)];
        $device = trim((string) config('clipshop.sms.textbee_device'));
        if ($device !== '') {
            $payload['deviceId'] = $device;             // leave empty to use the default phone on your TextBee account
        }
        $sim = trim((string) config('clipshop.sms.textbee_sim'));
        if ($sim !== '' && ctype_digit($sim) && (int) $sim <= 7) {
            $payload['simSlotIndex'] = (int) $sim;      // dual-SIM phones: 0 = SIM 1, 1 = SIM 2
        }

        // Optional: point to a CA certificate file (cacert.pem) when PHP cannot find one on its own ("cURL error 60").
        // Turning the check off is NOT an option; this keeps https safe.
        $options = [];
        $ca = trim((string) config('clipshop.sms.textbee_ca_bundle'));
        if ($ca !== '') {
            if (!is_file($ca)) {
                return ['status' => 'failed', 'error' => 'TEXTBEE_CA_BUNDLE points to a file that does not exist: ' . $ca];
            }
            $options['verify'] = $ca;
        }

        try {
            $res = Http::withOptions($options)->withHeaders(['x-api-key' => $key])->acceptJson()->asJson()
                ->connectTimeout(5)->timeout(10)->post($base . '/gateway/send-sms', $payload);
        } catch (\Throwable $e) {
            $detail = preg_replace('/\s*\(see https?:\/\/[^)]*\)/', '', $e->getMessage());   // drop the long technical link
            return ['status' => 'failed', 'error' => self::safe('Could not reach TextBee: ' . $detail, $key)];
        }

        $body = $res->json();
        $why = null;
        if (is_array($body)) {
            // A list of problems (validation) says more than the generic "Bad Request", so it goes first.
            $cands = is_array($body['message'] ?? null)
                ? [$body['message'], $body['error'] ?? null, $body['data']['message'] ?? null]
                : [$body['error'] ?? null, $body['message'] ?? null, $body['data']['message'] ?? null];
            foreach ($cands as $cand) {
                if (is_array($cand)) {
                    $cand = implode(', ', array_map('strval', $cand));
                }
                if (is_string($cand) && trim($cand) !== '') {
                    $why = rtrim(trim($cand), '. ');
                    break;
                }
            }
        }

        if ($res->successful()) {
            // TextBee's real answer is {"data": {"success": true, "smsBatchId": "..."}}. Anything else is not a confirmed send
            // (for example a web page from a proxy or a blocked connection that still says 200).
            $accepted = is_array($body) && (($body['data']['success'] ?? null) === true || !empty($body['data']['smsBatchId']));
            if ($accepted) {
                return ['status' => 'sent', 'error' => null];
            }
            $msg = is_array($body) ? 'TextBee did not accept the text: ' . ($why ?? 'unknown reason') : 'TextBee gave an answer that is not valid. Is something blocking the connection?';
            return ['status' => 'failed', 'error' => self::safe($msg, $key)];
        }
        $code = $res->status();
        $msg = match (true) {
            $code === 401 => 'TextBee rejected the API key (it is wrong, missing or revoked). Check TEXTBEE_API_KEY.',
            $code === 429 => 'TextBee limit reached' . ($why ? ': ' . $why : '') . '. Nothing was sent.',
            $code === 400 => 'TextBee refused the text' . ($why ? ': ' . $why : '') . '.',
            default => 'TextBee answered ' . $code . ($why ? ': ' . $why : ''),
        };
        return ['status' => 'failed', 'error' => self::safe($msg, $key)];
    }

    // Curly quotes, long dashes and the peso sign turn a text into the expensive 70-character kind. Use plain look-alikes.
    private static function plain(string $t): string
    {
        return strtr($t, ["\u{2018}" => "'", "\u{2019}" => "'", "\u{201C}" => '"', "\u{201D}" => '"', "\u{2013}" => '-', "\u{2014}" => '-', "\u{2026}" => '...', "\u{20B1}" => 'PHP ', "\u{00A0}" => ' ']);
    }

    // Never let the API key end up in the Messages page or in the log.
    private static function safe(string $text, string $key): string
    {
        return Str::limit(str_replace($key, '***', $text), 240);
    }
}
