<?php

namespace App\Support;

// Compares "face prints". The browser turns a face into 128 numbers (using face-api.js);
// two prints of the same person are close together, prints of different people are far apart.
// The distance below is the usual Euclidean distance. Smaller = more alike.
class FaceMatcher
{
    public const FACE_MAX = 0.50;     // live face vs the face registered earlier
    public const ID_SAME_MAX = 0.50;  // face on the ID shown now vs face on the ID registered earlier
    public const FACE_ID_MAX = 0.60;  // live face vs face on the ID (ID photos are older, so a bit looser)

    // Returns the 128 numbers as floats, or null if this is not a valid face print.
    public static function parse($v): ?array
    {
        if (!is_array($v) || count($v) !== 128) {
            return null;
        }
        $out = [];
        foreach ($v as $n) {
            if (!is_int($n) && !is_float($n) && !(is_string($n) && is_numeric($n))) {
                return null;
            }
            $f = (float) $n;
            if (!is_finite($f) || abs($f) > 3) {
                return null;
            }
            $out[] = $f;
        }
        return $out;
    }

    public static function distance(array $a, array $b): float
    {
        $sum = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $d = $a[$i] - $b[$i];
            $sum += $d * $d;
        }
        return sqrt($sum);
    }

    // Smallest distance between one print and a list of prints.
    public static function minDistance(array $list, array $v): float
    {
        $best = INF;
        foreach ($list as $one) {
            $best = min($best, self::distance($one, $v));
        }
        return $best;
    }
}
