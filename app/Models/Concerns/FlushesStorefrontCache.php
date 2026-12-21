<?php

namespace App\Models\Concerns;

use App\Support\StorefrontCache;

/**
 * Clears cached storefront payloads whenever a storefront-facing record is saved or deleted.
 */
trait FlushesStorefrontCache
{
    public static function bootFlushesStorefrontCache(): void
    {
        static::saved(fn () => StorefrontCache::flush());
        static::deleted(fn () => StorefrontCache::flush());
    }
}
