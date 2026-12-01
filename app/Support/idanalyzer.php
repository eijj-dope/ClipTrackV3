<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Talks to ID Analyzer (API v2, POST /scan). One call does everything:
//   - reads the ID (OCR) and checks that it is a real, untampered document (not a copy, a screen or an edited picture),
//   - compares the live selfie with the photo printed on the ID,
//   - gives one answer: accept, review or reject (decided by the KYC profile set in IDANALYZER_PROFILE).
// The browser never talks to ID Analyzer: the API key stays on the server.
//
// verify() returns:
//   ok          true only when the answer is "accept"
//   unavailable true when the service could not be used (no key, no internet, no credits...). Not the person's fault.
//   message     what to tell the person when ok is false
//   docNumber   the ID number read from the ID, or null if it could not be read
//   codes       warning codes from ID Analyzer (for the activity log, never shown as-is)
class IdAnalyzer
{
    public static function configured(): bool
    {
        return trim((string) config('idanalyzer.key')) !== '';
    }

    private static function baseUrl(): string
    {
        $custom = rtrim(trim((string) config('idanalyzer.base_url')), '/');
        if ($custom !== '') {
            return $custom;
        }
        return config('idanalyzer.region') === 'eu' ? 'https://api2-eu.idanalyzer.com' : 'https://api2.idanalyzer.com';
    }

    // "data:image/jpeg;base64,...." -> the plain base64 text, or null if it is not a readable JPG/PNG of a sensible size.
    public static function cleanImage($dataUrl, int $maxBytes = 2500000): ?string
    {
        if (!is_string($dataUrl) || !preg_match('#^data:image/(?:jpeg|png);base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) {
            return null;
        }
        $b64 = preg_replace('/\s+/', '', $m[1]);
        $bin = base64_decode($b64, true);
        if ($bin === false || strlen($bin) < 1000 || strlen($bin) > $maxBytes || !@getimagesizefromstring($bin)) {
            return null;
        }
        return $b64;
    }

    public static function verify(string $idDataUrl, string $selfieDataUrl): array
    {
        $fail = fn (string $msg, array $codes = []) => ['ok' => false, 'unavailable' => false, 'message' => $msg, 'docNumber' => null, 'codes' => $codes];
        $down = fn (string $msg) => ['ok' => false, 'unavailable' => true, 'message' => $msg, 'docNumber' => null, 'codes' => []];

        if (!self::configured()) {
            return $down('Face and ID checking is not set up on the server yet (IDANALYZER_API_KEY is empty in .env). Please tell the admin.');
        }
        $doc = self::cleanImage($idDataUrl);
        $face = self::cleanImage($selfieDataUrl, 1500000);
        if (!$doc || !$face) {
            return $fail('The photos could not be read. Please take them again (JPG or PNG).');
        }

        $options = [];
        $ca = trim((string) config('idanalyzer.ca_bundle'));
        if ($ca !== '') {
            if (!is_file($ca)) {
                return $down('IDANALYZER_CA_BUNDLE points to a file that does not exist: ' . $ca);
            }
            $options['verify'] = $ca;
        }

        try {
            $res = Http::withHeaders(['X-API-KEY' => trim((string) config('idanalyzer.key')), 'Accept' => 'application/json'])
                ->withOptions($options)
                ->timeout(max(10, (int) config('idanalyzer.timeout')))
                ->asJson()
                ->post(self::baseUrl() . '/scan', [
                    'profile' => (string) config('idanalyzer.profile'),
                    'document' => $doc,
                    'face' => $face,
                ]);
        } catch (\Throwable $e) {
            Log::warning('[ID Analyzer] request failed: ' . $e->getMessage());
            return $down('The ID check service could not be reached. Check the internet connection and try again.');
        }

        $json = $res->json();
        $json = is_array($json) ? $json : [];

        if (!$res->successful()) {
            $err = is_array($json['error'] ?? null) ? $json['error'] : [];
            Log::warning('[ID Analyzer] answered ' . $res->status() . ' ' . ($err['code'] ?? '') . ' ' . ($err['message'] ?? ''));
            // Wrong key, no credits left, too many requests, server trouble: not the person's fault.
            if (in_array($res->status(), [401, 402, 403, 429], true) || $res->status() >= 500) {
                return $down('The ID check service is not available right now (' . $res->status() . '). Please try again later or tell the admin.');
            }
            return $fail('The ID or selfie could not be read. Use a clear, well-lit photo of the whole ID, and a selfie where your face is fully visible.');
        }

        $codes = [];
        foreach ((array) ($json['warning'] ?? []) as $w) {
            if (is_array($w) && !empty($w['code'])) {
                $codes[] = strtoupper((string) $w['code']);
            }
        }
        $docNumber = self::field($json['data']['documentNumber'] ?? null);

        $decision = strtolower((string) ($json['decision'] ?? ''));
        $accepted = $decision === 'accept' || ($decision === 'review' && config('idanalyzer.accept_review'));
        if ($accepted) {
            return ['ok' => true, 'unavailable' => false, 'message' => '', 'docNumber' => $docNumber, 'codes' => $codes];
        }
        return ['ok' => false, 'unavailable' => false, 'message' => self::explain($codes, $decision), 'docNumber' => $docNumber, 'codes' => $codes];
    }

    // Data fields come back as a list of {value, confidence, source}, but be forgiving about the shape.
    private static function field($v): ?string
    {
        if (is_array($v) && isset($v[0])) {
            $v = $v[0];
        }
        if (is_array($v)) {
            $v = $v['value'] ?? null;
        }
        $v = is_scalar($v) ? trim((string) $v) : '';
        return $v === '' ? null : $v;
    }

    // A friendly sentence for the most common reasons. The exact codes are in the activity log and storage/logs.
    private static function explain(array $codes, string $decision): string
    {
        $has = function (string ...$needles) use ($codes) {
            foreach ($codes as $c) {
                foreach ($needles as $n) {
                    if (str_contains($c, $n)) {
                        return true;
                    }
                }
            }
            return false;
        };
        if ($has('FACE', 'BIOMETRIC', 'LIVENESS', 'SELFIE')) {
            return 'Your selfie could not be matched to the photo on the ID, or it did not look like a live person. Retake the selfie in good light, without glasses or a hat, looking straight at the camera.';
        }
        if ($has('EXPIRED')) {
            return 'This ID is expired. Please use a valid ID.';
        }
        if ($has('FAKE', 'FORG', 'TAMPER', 'SCREEN', 'RECAPTURE', 'PHOTOCOPY', 'EDIT', 'AUTHENT')) {
            return 'This ID could not be confirmed as a genuine, original document. Use the real ID (not a photo of a screen, a copy or a printout).';
        }
        if ($has('UNRECOGNIZED', 'UNSUPPORTED', 'DOCUMENT_TYPE', 'NOT_SUPPORTED')) {
            return 'This kind of ID is not supported. Use a government-issued ID such as a passport, driver\'s license, UMID or National ID.';
        }
        if ($decision === 'review') {
            return 'The ID check could not be sure it is you. Please try again with clearer photos.';
        }
        return 'The ID check did not pass. Please try again with clearer photos of your real ID and a live selfie.';
    }
}
