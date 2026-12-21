<?php

namespace App\Services\Storefront;

use App\Models\Page;
use App\Support\Locales;
use App\Support\StorefrontCache;
use App\Support\StorefrontUrl;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Builds the storefront sitemap: one <url> per page per locale, each listing every locale as an hreflang
 * alternate (plus x-default). Records marked noindex in their website data are left out.
 */
class StorefrontSitemap
{
    public function __construct(
        private readonly StorefrontArticlePresenter $articles,
    ) {}

    public function xml(): string
    {
        return StorefrontCache::remember('sitemap', fn (): string => $this->render(), 3600);
    }

    /**
     * Every indexable storefront route as [route name, parameters, last modified].
     *
     * @return array<int, array{route: string, parameters: array<string, string>, lastmod: CarbonInterface|null}>
     */
    public function entries(): array
    {
        $entries = [
            ['route' => 'website.home', 'parameters' => [], 'lastmod' => Page::homepage()?->updated_at],
            ['route' => 'website.articles.index', 'parameters' => [], 'lastmod' => null],
        ];

        $indexable = fn (Builder $query): Builder => $query->whereDoesntHave('websiteData', fn (Builder $data) => $data->where('robots_noindex', true));

        $collect = function (Builder $query, string $route) use (&$entries, $indexable): void {
            $indexable($query)->get(['id', 'slug', 'updated_at'])->each(function (Model $record) use (&$entries, $route): void {
                $entries[] = ['route' => $route, 'parameters' => ['slug' => (string) $record->getAttribute('slug')], 'lastmod' => $record->getAttribute('updated_at')];
            });
        };

        $collect(Page::query()->publiclyVisible()->whereNull('system_key'), 'website.pages.show');
        $collect($this->articles->visibleQuery(), 'website.articles.show');

        return $entries;
    }

    private function render(): string
    {
        $locales = Locales::activeOptions();
        $defaultLocale = Locales::defaultCode();
        $url = fn (string $route, array $parameters, string $locale): string => StorefrontUrl::route($route, [...$parameters, 'locale' => $locale]);
        $escape = fn (string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

        foreach ($this->entries() as $entry) {
            $alternates = collect($locales)
                ->map(fn (array $language): string => sprintf(
                    '    <xhtml:link rel="alternate" hreflang="%s" href="%s"/>',
                    $escape($language['code']),
                    $escape($url($entry['route'], $entry['parameters'], $language['code'])),
                ))
                ->push(sprintf(
                    '    <xhtml:link rel="alternate" hreflang="x-default" href="%s"/>',
                    $escape($url($entry['route'], $entry['parameters'], $defaultLocale)),
                ))
                ->implode("\n");

            foreach ($locales as $language) {
                $xml .= "  <url>\n"
                    .'    <loc>'.$escape($url($entry['route'], $entry['parameters'], $language['code'])).'</loc>'."\n"
                    .($entry['lastmod'] !== null ? '    <lastmod>'.$entry['lastmod']->toAtomString().'</lastmod>'."\n" : '')
                    .$alternates."\n"
                    ."  </url>\n";
            }
        }

        return $xml.'</urlset>'."\n";
    }
}
