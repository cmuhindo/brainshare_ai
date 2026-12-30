<?php

namespace App\Support;

class Level
{
    /** Finds a class level the student typed, e.g. "respiration for senior 3" gives "S.3". */
    public static function detect(string $text): ?string
    {
        if (preg_match('/(?<![\'’])\b(senior|primary|s|p)[\s.]*([1-7])\b/iu', $text, $m)) {
            $prefix = strtoupper($m[1][0]);

            return ($prefix === 'S' && $m[2] > 6) ? null : "{$prefix}.{$m[2]}";
        }

        if (preg_match('/\b(year|grade)\s*(\d{1,2})\b/i', $text, $m)) {
            return ucfirst(strtolower($m[1])).' '.$m[2];
        }

        return preg_match('/\b(?:for|at)\s+(?:a\s+)?(university|diploma)\b/i', $text, $m) ? ucfirst(strtolower($m[1])) : null;
    }
}
