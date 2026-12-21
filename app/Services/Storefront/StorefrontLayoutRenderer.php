<?php

namespace App\Services\Storefront;

use App\Enums\ArticleType;
use App\Models\Page;
use App\Models\StorefrontTemplate;
use App\Services\WebsiteBuilderService;
use App\Support\Locales;
use App\Support\StorefrontCache;
use App\Support\StorefrontCurrency;
use App\Support\StorefrontUrl;
use App\Support\WebsiteBuilder\BlockRegistry;
use App\Support\WebsiteBuilder\TemplateRegistry;

/**
 * Turns normalised builder layouts into storefront payloads for a locale: translated settings (falling back to the
 * default locale) and server-resolved block data (articles, video embeds), resolved in one pass per layout.
 * Published layouts are cached per layout + locale + currency.
 *
 * @phpstan-import-type BlockDefinition from BlockRegistry
 */
class StorefrontLayoutRenderer
{
    public function __construct(
        private readonly StorefrontArticlePresenter $articles,
        private readonly WebsiteBuilderService $builder,
    ) {}

    /**
     * Published sections of a builder page (homepage / CMS page), cached.
     *
     * @return array<int, array<string, mixed>>
     */
    public function publishedPage(Page $page, string $locale): array
    {
        return $this->sections($this->builder->publishedLayout($page), $locale, self::cacheKeyFor($page));
    }

    /**
     * Published template (or the default when it has never been edited), cached.
     *
     * @return array<string, mixed>
     */
    public function publishedTemplate(string $key, string $locale): array
    {
        $template = StorefrontTemplate::query()->where('key', $key)->first() ?? new StorefrontTemplate(['key' => $key]);

        return $this->template(
            $key,
            $this->builder->publishedLayout($template),
            $locale,
            $template->exists ? self::cacheKeyFor($template) : "default-template:{$key}",
        );
    }

    /**
     * Visible slot of a rendered template, or null when hidden.
     *
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>|null
     */
    public static function slot(array $template, string $key): ?array
    {
        $slots = is_array($template['slots'] ?? null) ? $template['slots'] : [];

        return collect($slots)->firstWhere('key', $key);
    }

    /**
     * @param  array<string, mixed>  $layout  Normalised page layout.
     * @param  string|null  $cacheKey  Cache identity for published layouts; null renders fresh (previews).
     * @return array<int, array<string, mixed>>
     */
    public function sections(array $layout, string $locale, ?string $cacheKey = null): array
    {
        $render = fn (): array => $this->renderSections($this->listOf($layout['sections'] ?? []), $locale);

        $sections = $cacheKey === null
            ? $render()
            : StorefrontCache::remember("layout:{$cacheKey}:{$locale}:".StorefrontCurrency::current(), $render);

        return $sections;
    }

    /**
     * @param  array<string, mixed>  $layout  Normalised template layout.
     * @return array{key: string, settings: array<string, mixed>, slots: array<int, array<string, mixed>>, positions: array<string, string>, sections_above: array<int, array<string, mixed>>, sections_below: array<int, array<string, mixed>>}
     */
    public function template(string $key, array $layout, string $locale, ?string $cacheKey = null): array
    {
        $definition = TemplateRegistry::get($key);

        $render = fn (): array => [
            'sections_above' => $this->renderSections($this->listOf($layout['sections_above'] ?? []), $locale),
            'sections_below' => $this->renderSections($this->listOf($layout['sections_below'] ?? []), $locale),
        ];

        $sections = $cacheKey === null
            ? $render()
            : StorefrontCache::remember("template:{$cacheKey}:{$locale}:".StorefrontCurrency::current(), $render);

        return [
            'key' => $key,
            'settings' => is_array($layout['settings'] ?? null) ? $layout['settings'] : [],
            'slots' => array_values(array_filter(
                $this->listOf($layout['slots'] ?? []),
                fn (array $slot): bool => (bool) ($slot['visible'] ?? true),
            )),
            'positions' => $definition['positions'] ?? [],
            'sections_above' => $sections['sections_above'],
            'sections_below' => $sections['sections_below'],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array<string, mixed>>
     */
    private function renderSections(array $sections, string $locale): array
    {
        $visible = array_values(array_filter(
            $sections,
            fn (array $section): bool => ! ($section['visibility']['hidden'] ?? false) && BlockRegistry::get((string) $section['type']) !== null,
        ));

        $resolved = array_map(fn (array $section): array => [
            'id' => (string) $section['id'],
            'type' => (string) $section['type'],
            'visibility' => [
                'desktop' => (bool) ($section['visibility']['desktop'] ?? true),
                'mobile' => (bool) ($section['visibility']['mobile'] ?? true),
            ],
            'settings' => $this->localizedSettings($section, $locale),
        ], $visible);

        return array_map(
            fn (array $section): array => [...$section, 'data' => $this->resolveData($section, $locale)],
            $resolved,
        );
    }

    /**
     * Settings merged with the locale's translations (default locale as fallback).
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function localizedSettings(array $section, string $locale): array
    {
        /** @var BlockDefinition $definition */
        $definition = BlockRegistry::get((string) $section['type']);
        $settings = is_array($section['settings'] ?? null) ? $section['settings'] : [];
        $translations = is_array($section['translations'] ?? null) ? $section['translations'] : [];
        $defaultLocale = Locales::defaultCode();
        $current = is_array($translations[$locale] ?? null) ? $translations[$locale] : [];
        $fallback = is_array($translations[$defaultLocale] ?? null) ? $translations[$defaultLocale] : [];

        foreach ($definition['fields'] as $field) {
            $key = $field['key'];

            if ($field['translatable']) {
                $settings[$key] = $this->pick($current[$key] ?? null, $fallback[$key] ?? null) ?? '';

                continue;
            }

            if ($field['type'] === 'list') {
                $settings[$key] = array_map(function (array $item) use ($field, $current, $fallback, $key): array {
                    foreach ($field['fields'] ?? [] as $subField) {
                        if ($subField['translatable']) {
                            $item[$subField['key']] = $this->pick(
                                $current[$key][$item['id']][$subField['key']] ?? null,
                                $fallback[$key][$item['id']][$subField['key']] ?? null,
                            ) ?? '';
                        }
                    }

                    return $item;
                }, $this->listOf($settings[$key] ?? []));
            }
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function resolveData(array $section, string $locale): array
    {
        $settings = $section['settings'];
        $limit = max(1, (int) ($settings['limit'] ?? 8));

        return match ($section['type']) {
            'hero' => ['video_embed_url' => StorefrontArticlePresenter::videoEmbedUrl($settings['video_url'] ?? null)],
            'video' => ['embed_url' => StorefrontArticlePresenter::videoEmbedUrl($settings['url'] ?? null)],
            'featured_articles' => [
                'articles' => $this->articleData($settings, $locale, $limit),
                'view_all_url' => StorefrontUrl::route('website.articles.index', ['locale' => $locale], false),
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<int, array<string, mixed>>
     */
    private function articleData(array $settings, string $locale, int $limit): array
    {
        $source = (string) ($settings['source'] ?? 'latest');

        if ($source === 'manual') {
            return array_slice($this->articles->cardsForIds(array_map('intval', $settings['article_ids'] ?? []), $locale), 0, $limit);
        }

        $articles = $this->articles->visibleQuery()
            ->with($this->articles->cardRelations())
            ->when($source === 'featured', fn ($query) => $query->where('is_featured', true))
            ->when($source === 'category', fn ($query) => $query->where('content_category_id', (int) ($settings['content_category_id'] ?? 0)))
            ->when($source === 'type', fn ($query) => $query->where('article_type', (ArticleType::tryFrom((string) ($settings['article_type'] ?? '')) ?? ArticleType::Article)->value))
            ->latest('published_at')
            ->latest('id')
            ->limit($limit)
            ->get();

        return $this->articles->cards($articles, $locale);
    }

    private function pick(mixed $value, mixed $fallback): ?string
    {
        foreach ([$value, $fallback] as $candidate) {
            if (is_string($candidate) && trim(strip_tags($candidate)) !== '') {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listOf(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    /**
     * Cache identity for a published layout owner.
     */
    public static function cacheKeyFor(Page|StorefrontTemplate $owner): string
    {
        return class_basename($owner).':'.$owner->getKey();
    }
}
