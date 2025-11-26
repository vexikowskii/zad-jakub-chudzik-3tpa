<?php

declare(strict_types=1);

namespace App\Helper;

class DmgHelper
{
    private static function levelScale(int $level): float
    {
        // proste skalowanie dmg względem levela
        // lvl 1 -> x1.0, lvl 2 -> x1.15, lvl 3 -> x1.3, itd.
        if ($level <= 1) {
            return 1.0;
        }

        return 1.0 + ($level - 1) * 0.15;
    }

    public static function calculateDamage(int $min, int $max, int $level = 1): int
    {
        $scale = self::levelScale($level);

        $scaledMin = (int) \floor($min * $scale);
        $scaledMax = (int) \floor($max * $scale);

        if ($scaledMax < $scaledMin) {
            $scaledMax = $scaledMin;
        }

        return random_int($scaledMin, $scaledMax);
    }
}
