<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SlugGenerator
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function unique(string $value, string $modelClass, string $column = 'slug', int|string|null $ignoreKey = null): string
    {
        $baseSlug = Str::slug($value);

        if ($baseSlug === '') {
            $baseSlug = 'item';
        }

        $baseSlug = Str::lower($baseSlug);
        $candidate = $baseSlug;
        $increment = 1;

        while (self::exists($candidate, $modelClass, $column, $ignoreKey)) {
            $candidate = "{$baseSlug}-{$increment}";
            $increment++;
        }

        return $candidate;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private static function exists(string $slug, string $modelClass, string $column, int|string|null $ignoreKey): bool
    {
        return $modelClass::query()
            ->where($column, $slug)
            ->when($ignoreKey !== null, fn ($query) => $query->whereKeyNot($ignoreKey))
            ->exists();
    }
}
