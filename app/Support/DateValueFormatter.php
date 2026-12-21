<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use Throwable;

class DateValueFormatter
{
    public static function toDateString(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        if (strlen($value) >= 10) {
            return substr($value, 0, 10);
        }

        return null;
    }

    public static function toIso8601String(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return (new DateTimeImmutable($value))->format(DATE_ATOM);
        } catch (Throwable) {
            return $value;
        }
    }
}
