<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class DecimalMath
{
    public static function add(string $left, string $right, int $scale = 4): string
    {
        $normalizedScale = self::normalizedScale($scale);

        return (string) BigDecimal::of($left)
            ->plus(BigDecimal::of($right))
            ->toScale($normalizedScale, RoundingMode::HalfUp);
    }

    public static function subtract(string $left, string $right, int $scale = 4): string
    {
        $normalizedScale = self::normalizedScale($scale);

        return (string) BigDecimal::of($left)
            ->minus(BigDecimal::of($right))
            ->toScale($normalizedScale, RoundingMode::HalfUp);
    }

    public static function multiply(string $left, string $right, int $scale = 4): string
    {
        $normalizedScale = self::normalizedScale($scale);

        return (string) BigDecimal::of($left)
            ->multipliedBy(BigDecimal::of($right))
            ->toScale($normalizedScale, RoundingMode::HalfUp);
    }

    public static function divide(string $left, string $right, int $scale = 4): string
    {
        $normalizedScale = self::normalizedScale($scale);

        return (string) BigDecimal::of($left)
            ->dividedBy(BigDecimal::of($right), $normalizedScale, RoundingMode::HalfUp);
    }

    /**
     * @return int<0, max>
     */
    private static function normalizedScale(int $scale): int
    {
        return max(0, $scale);
    }
}
