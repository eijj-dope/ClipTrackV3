<?php

namespace App\Support;

// Compares "face prints". The browser turns a face into about a thousand numbers (the Human library, "faceres" model);
// two prints of the same person are close together, prints of different people are far apart.
//
// The score is the same one the Human library uses (human.match.similarity): 0 to 1, higher = more alike.
// The library itself says a similarity above 0.5 can be considered a match. The minimum scores below are set in
// config/face.php (FACE_MATCH_MIN, ID_SAME_MIN, FACE_ID_MIN in .env). The "Test my face scan" button on the
// Face and ID page shows real scores, so they can be tuned to your cameras.
class FaceMatcher
{
    public const MIN_LEN = 256;    // an older face-api.js print has only 128 numbers: it is too short and must be registered again
    public const MAX_LEN = 2048;

    public static function faceMin(): float
    {
        return (float) config('face.face_min', 0.55);       // live face vs the face registered earlier
    }

    public static function idSameMin(): float
    {
        return (float) config('face.id_same_min', 0.50);    // face on the ID shown now vs face on the ID registered earlier
    }

    public static function faceIdMin(): float
    {
        return (float) config('face.face_id_min', 0.45);    // live face vs face on the ID (ID photos are older, so a bit looser)
    }

    // Returns the numbers as floats, or null if this is not a valid face print.
    public static function parse($v): ?array
    {
        if (!is_array($v)) {
            return null;
        }
        $n = count($v);
        if ($n < self::MIN_LEN || $n > self::MAX_LEN) {
            return null;
        }
        $out = [];
        foreach ($v as $x) {
            if (!is_int($x) && !is_float($x) && !(is_string($x) && is_numeric($x))) {
                return null;
            }
            $f = (float) $x;
            if (!is_finite($f) || abs($f) > 100) {
                return null;
            }
            $out[] = $f;
        }
        return $out;
    }

    // Same maths as human.match.similarity (order 2, multiplier 25, min 0.2, max 0.8). Prints of different length never match.
    public static function similarity(array $a, array $b): float
    {
        $n = count($a);
        if ($n === 0 || $n !== count($b)) {
            return 0.0;
        }
        $sum = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $d = $a[$i] - $b[$i];
            $sum += $d * $d;
        }
        $dist = round(25 * $sum, 2);
        if ($dist == 0) {
            return 1.0;
        }
        $norm = (1 - sqrt($dist) / 100 - 0.2) / 0.6;
        return round(max(0.0, min(1.0, $norm)), 2);
    }

    // Best score between one print and a list of prints.
    public static function maxSimilarity(array $list, array $v): float
    {
        $best = 0.0;
        foreach ($list as $one) {
            $best = max($best, self::similarity($one, $v));
        }
        return $best;
    }
}
