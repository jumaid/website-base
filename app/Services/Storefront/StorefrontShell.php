<?php

namespace App\Services\Storefront;

use App\Models\BusinessSetting;
use App\Models\Language;
use App\Models\StorefrontSetting;
use App\Support\Locales;
use App\Support\StorageHelper;
use App\Support\StorefrontCache;
use App\Support\StorefrontCurrency;
use App\Support\StorefrontStrings;
use App\Support\StorefrontUrl;
use App\Support\TranslationSync;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

/**
 * The site shell shared with every storefront page (and the builder preview): site identity, header/footer
 * navigation, announcement bar, footer details, locales with hreflang alternates, currencies and UI strings.
 */
class StorefrontShell
{
    public function __construct(private readonly StorefrontNavigationPresenter $navigation) {}

    /**
     * @param  array<string, mixed>|null  $preview  Builder preview context (target, ids) when rendering inside the editor.
     * @return array<string, mixed>
     */
    public function payload(Request $request, Language $language, ?array $preview = null): array
    {
        $locale = (string) $language->code;
        $currency = StorefrontCurrency::current();

        return [
            ...StorefrontCache::remember("shell:{$locale}", fn (): array => $this->cachedPayload($locale)),
            'locale' => [
                'code' => $locale,
                'name' => (string) $language->name,
                'native_name' => (string) $language->native_name,
                'is_rtl' => (bool) $language->is_rtl,
            ],
            'alternates' => $preview === null ? $this->alternates($request) : [],
            'currency' => collect(StorefrontCurrency::options())->firstWhere('code', $currency),
            'currencies' => StorefrontCurrency::options(),
            'urls' => [
                'home' => StorefrontUrl::route('website.home', ['locale' => $locale], false),
                'blog' => StorefrontUrl::route('website.articles.index', ['locale' => $locale], false),
                'currency' => StorefrontUrl::route('website.currency.update', [], false),
                'account' => StorefrontUrl::route('website.account.index', ['locale' => $locale], false),
            ],
            'customer' => $preview === null && $request->user() !== null
                ? ['name' => (string) $request->user()->name]
                : null,
            'preview' => $preview,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cachedPayload(string $locale): array
    {
        $settings = StorefrontSetting::current();
        $business = BusinessSetting::query()->first(['name', 'logo_path']);

        return [
            'site' => [
                'name' => (string) ($business?->name ?: config('app.name')),
                'logo_url' => $settings->getAttribute('logo_url') ?: StorageHelper::publicUrl($business?->logo_path),
                'header_sticky' => (bool) ($settings->getAttribute('header_sticky') ?? true),
            ],
            'navigation' => $this->navigation->menus($locale),
            'announcement' => $settings->announcement_enabled
                ? TranslationSync::pick($settings->translations, $locale, 'announcement_text')
                : null,
            'footer' => [
                'about' => TranslationSync::pick($settings->translations, $locale, 'footer_about'),
                'contact_email' => $settings->contact_email,
                'contact_phone' => $settings->contact_phone,
                'whatsapp_number' => $settings->whatsapp_number,
                'social' => array_filter([
                    'instagram' => $settings->instagram_url,
                    'facebook' => $settings->facebook_url,
                    'tiktok' => $settings->tiktok_url,
                ]),
            ],
            'locales' => Locales::activeOptions(),
            'default_locale' => Locales::defaultCode(),
            'strings' => StorefrontStrings::all(),
        ];
    }

    /**
     * The current page in every active locale (language switcher + hreflang).
     *
     * @return array<int, array{code: string, url: string, is_default: bool}>
     */
    private function alternates(Request $request): array
    {
        $route = $request->route();
        $name = $route instanceof \Illuminate\Routing\Route ? $route->getName() : null;

        if ($name === null || ! Route::has(StorefrontUrl::baseName($name))) {
            return [];
        }

        $parameters = Arr::except($route->parameters(), 'locale');

        return collect(Locales::activeOptions())
            ->map(fn (array $language): array => [
                'code' => $language['code'],
                'url' => StorefrontUrl::route($name, [...$parameters, 'locale' => $language['code']]),
                'is_default' => $language['is_default'],
            ])
            ->values()
            ->all();
    }
}
