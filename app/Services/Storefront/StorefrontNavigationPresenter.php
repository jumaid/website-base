<?php

namespace App\Services\Storefront;

use App\Enums\NavigationLinkType;
use App\Models\ContentCategory;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Support\StorefrontCache;
use App\Support\StorefrontUrl;
use App\Support\TranslationSync;
use Illuminate\Support\Collection;

/**
 * Resolves header/footer navigation items into locale-aware links. Items whose target is hidden
 * (unpublished page, hidden category) are dropped. Cached per locale.
 */
class StorefrontNavigationPresenter
{
    /**
     * @return array{header: array<int, array{label: string, url: string, open_in_new_tab: bool, is_external: bool}>, footer: array<int, array{label: string, url: string, open_in_new_tab: bool, is_external: bool}>}
     */
    public function menus(string $locale): array
    {
        return StorefrontCache::remember("navigation:{$locale}", function () use ($locale): array {
            $items = NavigationItem::query()
                ->with('translations')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $targets = $this->targets($items);

            $menus = ['header' => [], 'footer' => []];

            foreach ($items as $item) {
                $url = $this->resolveUrl($item, $locale, $targets);

                if ($url === null || ! array_key_exists($item->menu, $menus)) {
                    continue;
                }

                $menus[$item->menu][] = [
                    'label' => (string) TranslationSync::pick($item->translations, $locale, 'label', $item->label),
                    'url' => $url,
                    'open_in_new_tab' => $item->open_in_new_tab,
                    'is_external' => $item->link_type === NavigationLinkType::Url && preg_match('#^https?://#i', $url) === 1,
                ];
            }

            return $menus;
        });
    }

    /**
     * Page / category slugs for every linked record, fetched in one query per type.
     *
     * @param  Collection<int, NavigationItem>  $items
     * @return array<string, array<int, string>>
     */
    private function targets(Collection $items): array
    {
        $idsFor = fn (NavigationLinkType $type): array => $items
            ->where('link_type', $type)
            ->pluck('linkable_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            NavigationLinkType::Page->value => Page::query()
                ->publiclyVisible()
                ->whereIn('id', $idsFor(NavigationLinkType::Page))
                ->get(['id', 'slug', 'system_key'])
                ->mapWithKeys(fn (Page $page): array => [$page->id => $page->system_key === Page::HOME_KEY ? '' : (string) $page->slug])
                ->all(),
            NavigationLinkType::ContentCategory->value => ContentCategory::query()
                ->whereIn('id', $idsFor(NavigationLinkType::ContentCategory))
                ->pluck('slug', 'id')
                ->all(),
        ];
    }

    /**
     * @param  array<string, array<int, string>>  $targets
     */
    private function resolveUrl(NavigationItem $item, string $locale, array $targets): ?string
    {
        $slug = $item->linkable_id === null ? null : ($targets[$item->link_type->value][$item->linkable_id] ?? null);

        return match ($item->link_type) {
            NavigationLinkType::Url => blank($item->url) ? null : (string) $item->url,
            NavigationLinkType::Articles => StorefrontUrl::route('website.articles.index', ['locale' => $locale], false),
            NavigationLinkType::Page => match ($slug) {
                null => null,
                '' => StorefrontUrl::route('website.home', ['locale' => $locale], false),
                default => StorefrontUrl::route('website.pages.show', ['locale' => $locale, 'slug' => $slug], false),
            },
            NavigationLinkType::ContentCategory => $slug === null ? null : StorefrontUrl::route('website.articles.index', ['locale' => $locale, 'category' => $slug], false),
        };
    }
}
