<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\WebsiteDataUpsertRequest;
use App\Models\Article;
use App\Models\Language;
use App\Models\Page;
use App\Models\WebsiteData;
use App\Models\WebsiteDataTranslation;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class WebsiteDataController extends Controller
{
    public function edit(Request $request, string $entityType, int $entityId): Response
    {
        $entity = $this->resolveEntity($entityType, $entityId);
        $defaultLocale = $this->resolveDefaultLocale();
        $entityTitle = $this->resolveEntityTitle($entityType, $entity);
        $backUrl = $this->resolveBackUrl(
            $request->string('back')->toString(),
            $this->resolveDefaultBackUrl($entityType, $entity),
        );

        $languages = Language::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['code', 'name', 'native_name', 'is_rtl', 'is_default'])
            ->map(fn (Language $language): array => [
                'code' => $language->code,
                'name' => $language->name,
                'native_name' => $language->native_name,
                'is_rtl' => $language->is_rtl,
                'is_default' => $language->is_default,
            ])
            ->values();

        $websiteData = $entity->websiteData;
        $translationLookup = $websiteData?->translations
            ->keyBy('locale')
            ?? collect();

        $translations = $languages->map(function (array $language) use ($translationLookup, $entityTitle, $defaultLocale): array {
            /** @var WebsiteDataTranslation|null $translation */
            $translation = $translationLookup->get($language['code']);
            $existingPageTitle = $translation instanceof WebsiteDataTranslation ? $translation->page_title : null;
            $existingMetaTitle = $translation instanceof WebsiteDataTranslation ? $translation->meta_title : null;
            $existingMetaDescription = $translation instanceof WebsiteDataTranslation ? $translation->meta_description : null;
            $existingOgTitle = $translation instanceof WebsiteDataTranslation ? $translation->og_title : null;
            $existingOgDescription = $translation instanceof WebsiteDataTranslation ? $translation->og_description : null;
            $existingExcerpt = $translation instanceof WebsiteDataTranslation ? $translation->excerpt : null;

            return [
                'locale' => $language['code'],
                'page_title' => $existingPageTitle
                    ?? ($language['code'] === $defaultLocale ? $entityTitle : null),
                'meta_title' => $existingMetaTitle,
                'meta_description' => $existingMetaDescription,
                'og_title' => $existingOgTitle,
                'og_description' => $existingOgDescription,
                'excerpt' => $existingExcerpt,
            ];
        })->values();

        $publishedAt = $websiteData !== null && $websiteData->published_at !== null
            ? Carbon::parse((string) $websiteData->published_at)->format('Y-m-d\\TH:i')
            : null;

        return Inertia::render('management/WebsiteData/Edit', [
            'entity' => [
                'type' => $entityType,
                'id' => $entity->getKey(),
                'title' => $entityTitle,
                'label' => $this->resolveEntityLabel($entityType),
                'back_url' => $backUrl,
            ],
            'website_data' => [
                'canonical_url' => $websiteData?->canonical_url,
                'social_image_url' => $websiteData?->social_image_url,
                'robots_noindex' => $websiteData !== null ? $websiteData->robots_noindex : false,
                'robots_nofollow' => $websiteData !== null ? $websiteData->robots_nofollow : false,
                'is_published' => $websiteData !== null ? $websiteData->is_published : false,
                'published_at' => $publishedAt,
                'translations' => $translations,
            ],
            'languages' => $languages,
            'default_locale' => $defaultLocale,
        ]);
    }

    public function update(WebsiteDataUpsertRequest $request, string $entityType, int $entityId): RedirectResponse
    {
        $entity = $this->resolveEntity($entityType, $entityId);
        $validated = $request->validated();
        $defaultLocale = $this->resolveDefaultLocale();
        $entityTitle = $this->resolveEntityTitle($entityType, $entity);

        DB::transaction(function () use ($entity, $validated, $defaultLocale, $entityTitle): void {
            /** @var WebsiteData $websiteData */
            $websiteData = $entity->websiteData()->firstOrCreate([]);

            $websiteData->fill(Arr::only($validated, [
                'canonical_url',
                'social_image_url',
                'robots_noindex',
                'robots_nofollow',
                'is_published',
                'published_at',
            ]));

            $websiteData->save();

            $this->syncTranslations(
                $websiteData,
                $validated['translations'] ?? [],
                $defaultLocale,
                $entityTitle,
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Website data updated.')]);

        $backUrl = $this->resolveBackUrl(
            $request->string('back_url')->toString(),
            $this->resolveDefaultBackUrl($entityType, $entity),
        );

        return redirect($backUrl);
    }

    /**
     * @param  array<int, array<string, mixed>>  $translationsPayload
     */
    private function syncTranslations(
        WebsiteData $websiteData,
        array $translationsPayload,
        string $defaultLocale,
        string $entityTitle,
    ): void {
        /** @var Collection<int, array<string, mixed>> $translations */
        $translations = collect($translationsPayload)
            ->filter(fn (array $translation): bool => filled($translation['locale'] ?? null));

        $keptLocales = [];

        $translations->each(function (array $translation) use ($websiteData, $defaultLocale, $entityTitle, &$keptLocales): void {
            $locale = (string) $translation['locale'];

            $normalized = [
                'page_title' => blank($translation['page_title'] ?? null)
                    ? ($locale === $defaultLocale ? $entityTitle : null)
                    : (string) $translation['page_title'],
                'meta_title' => blank($translation['meta_title'] ?? null) ? null : (string) $translation['meta_title'],
                'meta_description' => blank($translation['meta_description'] ?? null) ? null : (string) $translation['meta_description'],
                'og_title' => blank($translation['og_title'] ?? null) ? null : (string) $translation['og_title'],
                'og_description' => blank($translation['og_description'] ?? null) ? null : (string) $translation['og_description'],
                'excerpt' => blank($translation['excerpt'] ?? null) ? null : (string) $translation['excerpt'],
            ];

            $shouldPersist = collect($normalized)->some(fn ($value): bool => filled($value));

            if (! $shouldPersist) {
                $websiteData->translations()->where('locale', $locale)->delete();

                return;
            }

            $keptLocales[] = $locale;

            $websiteData->translations()->updateOrCreate(
                ['locale' => $locale],
                $normalized,
            );
        });

        $websiteData->translations()
            ->whereNotIn('locale', $keptLocales)
            ->delete();
    }

    private function resolveEntity(string $entityType, int $entityId): Page|Article
    {
        return match ($entityType) {
            'page' => Page::query()->with('websiteData.translations')->findOrFail($entityId),
            'article' => Article::query()->with('websiteData.translations')->findOrFail($entityId),
            default => abort(404),
        };
    }

    private function resolveEntityLabel(string $entityType): string
    {
        return match ($entityType) {
            'page' => 'Page',
            'article' => 'Article',
            default => 'Record',
        };
    }

    private function resolveEntityTitle(string $entityType, Page|Article $entity): string
    {
        return match ($entityType) {
            'page' => (string) ($entity->title ?? "Page #{$entity->getKey()}"),
            'article' => (string) ($entity->title ?? "Article #{$entity->getKey()}"),
            default => "Record #{$entity->getKey()}",
        };
    }

    private function resolveDefaultBackUrl(string $entityType, Page|Article $entity): string
    {
        return match ($entityType) {
            'page' => route('cms.pages.show', $entity),
            'article' => route('cms.articles.show', $entity),
            default => route('dashboard'),
        };
    }

    private function resolveBackUrl(?string $backUrl, string $fallback): string
    {
        if (! is_string($backUrl) || blank($backUrl)) {
            return $fallback;
        }

        if (str_starts_with($backUrl, '/')) {
            return $backUrl;
        }

        return $fallback;
    }

    private function resolveDefaultLocale(): string
    {
        return Language::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->value('code')
            ?? Language::query()->where('is_active', true)->orderBy('name')->value('code')
            ?? 'en';
    }
}
