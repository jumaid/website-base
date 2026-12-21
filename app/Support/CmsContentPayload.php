<?php

namespace App\Support;

use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\StorefrontSetting;
use App\Models\StorefrontSettingTranslation;
use App\Models\User;
use App\Models\WebsiteData;
use App\Services\TranslationService;
use Carbon\Carbon;

/**
 * Shared Inertia payload builders for CMS admin screens (pages, articles, taxonomies, storefront settings).
 */
class CmsContentPayload
{
    /**
     * Props every multilingual CMS form needs: languages, default locale, status options and auto-translate availability.
     *
     * @return array<string, mixed>
     */
    public static function formProps(): array
    {
        return [
            'languages' => Locales::activeOptions(),
            'default_locale' => Locales::defaultCode(),
            'status_options' => ContentStatus::options(),
            'auto_translate_enabled' => app(TranslationService::class)->isEnabled(),
        ];
    }

    /**
     * @return array{can_create: bool, can_update: bool, can_delete: bool, can_approve: bool}
     */
    public static function permissions(?User $user): array
    {
        $can = fn (string $ability): bool => $user?->can($ability) ?? false;

        return [
            'can_create' => $can('cms.create'),
            'can_update' => $can('cms.update'),
            'can_delete' => $can('cms.delete'),
            'can_approve' => $can('cms.approve'),
        ];
    }

    /**
     * Base fields shared by pages and articles.
     *
     * @return array<string, mixed>
     */
    public static function content(Page|Article $content): array
    {
        return [
            'id' => $content->id,
            'slug' => $content->slug,
            'title' => $content->title,
            'summary' => $content->summary,
            'body' => $content->body,
            'status' => $content->status->value,
            'status_label' => $content->status->label(),
            'allowed_statuses' => $content->status->selectableValues(),
            'published_at' => DateValueFormatter::toIso8601String($content->published_at),
            'created_at' => DateValueFormatter::toIso8601String($content->created_at),
            'updated_at' => DateValueFormatter::toIso8601String($content->updated_at),
            'website_data' => self::websiteData($content->websiteData),
            'is_system' => $content instanceof Page && $content->isSystem(),
            'has_layout' => $content instanceof Page && ($content->published_layout !== null || $content->draft_layout !== null),
            'translations' => $content->translations->map(fn ($translation): array => [
                'locale' => $translation->locale,
                'title' => $translation->title,
                'summary' => $translation->summary,
                'body' => $translation->body,
            ])->values()->all(),
        ];
    }

    /**
     * @param  iterable<int, MediaAsset>  $mediaAssets
     * @return array<int, array{id: int, image_url: string, alt: string|null, is_primary: bool, sort_order: int}>
     */
    public static function images(iterable $mediaAssets): array
    {
        return collect($mediaAssets)
            ->sortBy([['is_primary', 'desc'], ['sort_order', 'asc']])
            ->map(fn (MediaAsset $asset): array => [
                'id' => $asset->id,
                'image_url' => $asset->url(),
                'alt' => $asset->alt,
                'is_primary' => $asset->is_primary,
                'sort_order' => $asset->sort_order,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function websiteData(?WebsiteData $websiteData): ?array
    {
        if ($websiteData === null) {
            return null;
        }

        return [
            'canonical_url' => $websiteData->canonical_url,
            'social_image_url' => $websiteData->social_image_url,
            'robots_noindex' => $websiteData->robots_noindex,
            'robots_nofollow' => $websiteData->robots_nofollow,
            'is_published' => $websiteData->is_published,
            'published_at' => $websiteData->published_at !== null
                ? Carbon::parse((string) $websiteData->published_at)->format('Y-m-d\TH:i')
                : null,
            'translations' => $websiteData->translations
                ->map(fn ($translation): array => [
                    'locale' => $translation->locale,
                    'page_title' => $translation->page_title,
                    'meta_title' => $translation->meta_title,
                    'meta_description' => $translation->meta_description,
                    'og_title' => $translation->og_title,
                    'og_description' => $translation->og_description,
                    'excerpt' => $translation->excerpt,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Storefront settings form values (settings page and the builder's global sections panel).
     *
     * @return array<string, mixed>
     */
    public static function storefrontSettings(): array
    {
        $settings = StorefrontSetting::current();

        return [
            'announcement_enabled' => $settings->announcement_enabled,
            'logo_url' => $settings->logo_url,
            'header_sticky' => $settings->header_sticky,
            'contact_email' => $settings->contact_email,
            'contact_phone' => $settings->contact_phone,
            'whatsapp_number' => $settings->whatsapp_number,
            'instagram_url' => $settings->instagram_url,
            'facebook_url' => $settings->facebook_url,
            'tiktok_url' => $settings->tiktok_url,
            'translations' => $settings->translations
                ->map(fn (StorefrontSettingTranslation $translation): array => $translation->only(['locale', ...StorefrontSetting::TRANSLATABLE_FIELDS]))
                ->values()
                ->all(),
        ];
    }
}
