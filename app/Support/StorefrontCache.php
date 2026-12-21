<?php

namespace App\Support;

use App\Models\Concerns\FlushesStorefrontCache;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Versioned cache for storefront payloads (presenters, navigation, builder block data).
 * Any save of storefront-facing data bumps the version via {@see FlushesStorefrontCache}.
 */
class StorefrontCache
{
    private const string VERSION_KEY = 'storefront:cache-version';

    private const int TTL_SECONDS = 600;

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public static function remember(string $key, Closure $callback, ?int $ttlSeconds = null): mixed
    {
        return Cache::remember(
            'storefront:'.self::version().':'.$key,
            $ttlSeconds ?? self::TTL_SECONDS,
            $callback,
        );
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    private static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
