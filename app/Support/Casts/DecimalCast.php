<?php

namespace App\Support\Casts;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<?string, ?string>
 */
class DecimalCast implements CastsAttributes
{
    public function __construct(private int $scale = 4) {}

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return (string) BigDecimal::of((string) $value)->toScale($this->normalizedScale(), RoundingMode::HalfUp);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) BigDecimal::of((string) $value)->toScale($this->normalizedScale(), RoundingMode::HalfUp);
    }

    /**
     * @return int<0, max>
     */
    private function normalizedScale(): int
    {
        return max(0, $this->scale);
    }
}
