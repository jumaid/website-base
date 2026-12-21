<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * URLs for the public storefront. The default language (English, OD-01) is served from the site root (`/blog`),
 * every other active language under its code (`/dv/blog`). Each storefront route is registered twice in
 * `routes/web.php`: `website.*` (root, default language) and `website.localized.*` (`{locale}` prefix).
 */
class StorefrontUrl
{
    public const string PREFIX = 'website.';

    public const string LOCALIZED_PREFIX = 'website.localized.';

    /**
     * Drop-in for `route()` with storefront route names: pass the language as the `locale` parameter (omitted, null
     * or the default language → root URL). Names without a localized twin (e.g. `website.currency.update`) pass
     * straight through to `route()`.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function route(string $name, array $parameters = [], bool $absolute = true): string
    {
        $locale = $parameters['locale'] ?? null;
        unset($parameters['locale']);

        $name = self::baseName($name);
        $localizedName = self::localizedName($name);

        if ($locale === null || $locale === '' || $locale === Locales::defaultCode() || ! Route::has($localizedName)) {
            return route($name, $parameters, $absolute);
        }

        return route($localizedName, ['locale' => (string) $locale, ...$parameters], $absolute);
    }

    /**
     * Storefront equivalent of `to_route()`.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function redirect(string $name, array $parameters = [], int $status = 302): RedirectResponse
    {
        return redirect()->to(self::route($name, $parameters), $status);
    }

    /**
     * The root (default-language) route name for either variant: `website.localized.pages.show` → `website.pages.show`.
     */
    public static function baseName(string $name): string
    {
        return Str::startsWith($name, self::LOCALIZED_PREFIX)
            ? self::PREFIX.Str::after($name, self::LOCALIZED_PREFIX)
            : $name;
    }

    /**
     * The `{locale}`-prefixed twin of a storefront route name: `website.pages.show` → `website.localized.pages.show`.
     */
    public static function localizedName(string $name): string
    {
        return self::LOCALIZED_PREFIX.Str::after(self::baseName($name), self::PREFIX);
    }
}
