<?php

namespace App\Services\Storefront;

use App\Models\WebsiteData;
use App\Support\TranslationSync;

/**
 * SEO props for any public record with `WebsiteData`: translated meta/Open Graph fields with per-record fallbacks.
 */
class StorefrontSeo
{
    /**
     * @param  array{title: string, description: string|null, image: string|null}  $fallback
     * @return array<string, mixed>
     */
    public static function for(?WebsiteData $websiteData, string $locale, array $fallback): array
    {
        $translations = $websiteData === null ? collect() : $websiteData->translations;

        return [
            'title' => TranslationSync::pick($translations, $locale, 'meta_title')
                ?? TranslationSync::pick($translations, $locale, 'page_title')
                ?? $fallback['title'],
            'description' => TranslationSync::pick($translations, $locale, 'meta_description')
                ?? ($fallback['description'] !== '' ? $fallback['description'] : null),
            'og_title' => TranslationSync::pick($translations, $locale, 'og_title'),
            'og_description' => TranslationSync::pick($translations, $locale, 'og_description'),
            'image' => filled($websiteData?->social_image_url) ? $websiteData->social_image_url : $fallback['image'],
            'canonical_url' => $websiteData?->canonical_url,
            'noindex' => $websiteData !== null && (bool) $websiteData->robots_noindex,
            'nofollow' => $websiteData !== null && (bool) $websiteData->robots_nofollow,
        ];
    }
}
