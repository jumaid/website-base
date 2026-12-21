<?php

namespace App\Services\Storefront;

use App\Models\Article;
use App\Models\Page;
use App\Support\TranslationSync;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Page props for storefront pages: builder pages (homepage, CMS pages) and the fixed-template pages (blog,
 * article). Shared by the public controllers and the builder preview so both render
 * exactly the same data.
 */
class StorefrontTemplateData
{
    public function __construct(
        private readonly StorefrontArticleListing $articleListing,
        private readonly StorefrontArticlePresenter $articles,
    ) {}

    /**
     * Title, summary and SEO for a builder page.
     *
     * @return array<string, mixed>
     */
    public function page(Page $page, string $locale): array
    {
        $page->loadMissing(['translations', 'websiteData.translations']);

        $title = (string) TranslationSync::pick($page->translations, $locale, 'title', $page->title);
        $summary = TranslationSync::pick($page->translations, $locale, 'summary', $page->summary);

        return [
            'id' => $page->id,
            'slug' => $page->slug,
            'title' => $title,
            'summary' => $summary,
            'is_homepage' => $page->isHomepage(),
            'seo' => StorefrontSeo::for($page->websiteData, $locale, [
                'title' => $title,
                'description' => $summary,
                'image' => null,
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    public function blog(Request $request, array $template, string $locale): array
    {
        return $this->articleListing->list(
            $request,
            $locale,
            (int) ($template['settings']['per_page'] ?? 12),
            StorefrontLayoutRenderer::slot($template, 'featured') !== null,
        );
    }

    /**
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>|null
     */
    public function article(string $slug, array $template, string $locale): ?array
    {
        $article = $this->articles->detail($slug, $locale);

        if ($article === null) {
            return null;
        }

        $relatedSlot = StorefrontLayoutRenderer::slot($template, 'related_articles');
        $categorySlug = $article['category']['slug'] ?? null;

        return [
            'article' => $article,
            'related_articles' => $relatedSlot === null ? [] : $this->articles->cards(
                $this->articles->visibleQuery()
                    ->with($this->articles->cardRelations())
                    ->whereKeyNot($article['id'])
                    ->when($categorySlug !== null, fn (Builder $query) => $query->whereHas('category', fn (Builder $category) => $category->where('slug', $categorySlug)))
                    ->latest('published_at')
                    ->limit((int) ($relatedSlot['settings']['limit'] ?? 3))
                    ->get(),
                $locale,
            ),
        ];
    }

    /**
     * A record to render a template preview with (the newest visible one, preferring ones with images).
     */
    public function sampleSlug(string $templateKey): ?string
    {
        return match ($templateKey) {
            'article' => $this->articles->visibleQuery()->whereHas('mediaAssets')->latest('published_at')->value('slug')
                ?? $this->articles->visibleQuery()->latest('published_at')->value('slug'),
            default => null,
        };
    }

    /**
     * Options for the preview's "sample record" picker.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function sampleOptions(string $templateKey): array
    {
        $rows = match ($templateKey) {
            'article' => $this->articles->visibleQuery()->latest('published_at')->limit(200)->get(['slug', 'title'])
                ->map(fn (Article $article): array => ['value' => (string) $article->slug, 'label' => (string) $article->title]),
            default => collect(),
        };

        return $rows->values()->all();
    }
}
