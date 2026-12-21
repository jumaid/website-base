<?php

namespace App\Services\Storefront;

use App\Models\Article;
use App\Models\ContentCategory;
use App\Models\ContentTag;
use App\Models\MediaAsset;
use App\Support\DateValueFormatter;
use App\Support\RichText;
use App\Support\StorefrontCache;
use App\Support\StorefrontUrl;
use App\Support\TranslationSync;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Storefront articles (blog, tutorials, videos, stories): translated title/summary/body, featured image, category,
 * tags, type and URL. Only {@see Article::publiclyVisible()} content is presented.
 */
class StorefrontArticlePresenter
{
    /**
     * @return Builder<Article>
     */
    public function visibleQuery(): Builder
    {
        return Article::query()->publiclyVisible();
    }

    /**
     * @return array<int|string, mixed>
     */
    public function cardRelations(): array
    {
        return [
            'translations',
            'category.translations',
            'tags.translations',
            'mediaAssets' => fn (MorphMany $query) => $query->orderByDesc('is_primary')->orderBy('sort_order'),
        ];
    }

    /**
     * @param  iterable<int, Article>  $articles  Loaded with {@see self::cardRelations()}.
     * @return array<int, array<string, mixed>>
     */
    public function cards(iterable $articles, string $locale): array
    {
        return collect($articles)
            ->map(fn (Article $article): array => $this->card($article, $locale))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $articleIds
     * @return array<int, array<string, mixed>>
     */
    public function cardsForIds(array $articleIds, string $locale): array
    {
        if ($articleIds === []) {
            return [];
        }

        $articles = $this->visibleQuery()
            ->with($this->cardRelations())
            ->whereIn('id', $articleIds)
            ->get()
            ->sortBy(fn (Article $article): int|false => array_search($article->id, $articleIds, true))
            ->values();

        return $this->cards($articles, $locale);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(string $slug, string $locale): ?array
    {
        return StorefrontCache::remember("article:{$slug}:{$locale}", function () use ($slug, $locale): ?array {
            $article = $this->visibleQuery()
                ->with([
                    ...$this->cardRelations(),
                    'websiteData.translations',
                ])
                ->where('slug', $slug)
                ->first();

            if ($article === null) {
                return null;
            }

            $card = $this->card($article, $locale);
            $body = RichText::sanitize(TranslationSync::pick($article->translations, $locale, 'body', $article->body));

            return [
                ...$card,
                'body' => $body,
                'video_embed_url' => self::videoEmbedUrl($article->video_url),
                'images' => $article->mediaAssets
                    ->map(fn (MediaAsset $asset): array => ['url' => $asset->url(), 'alt' => (string) ($asset->alt ?: $card['title'])])
                    ->values()
                    ->all(),
                'seo' => StorefrontSeo::for($article->websiteData, $locale, [
                    'title' => (string) $card['title'],
                    'description' => $card['summary'] ?? RichText::toPlainText($body, 160),
                    'image' => $card['image']['url'] ?? null,
                ]),
            ];
        });
    }

    /**
     * YouTube / Vimeo embed URL for a video page URL; null for anything else.
     */
    public static function videoEmbedUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $matches) === 1) {
            return 'https://www.youtube-nocookie.com/embed/'.$matches[1];
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $matches) === 1) {
            return 'https://player.vimeo.com/video/'.$matches[1];
        }

        return null;
    }

    public function url(Article $article, string $locale): string
    {
        return StorefrontUrl::route('website.articles.show', ['locale' => $locale, 'slug' => $article->slug], false);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Article $article, string $locale): array
    {
        $title = (string) TranslationSync::pick($article->translations, $locale, 'title', $article->title);
        /** @var MediaAsset|null $image */
        $image = $article->mediaAssets->first();

        return [
            'id' => $article->id,
            'slug' => $article->slug,
            'title' => $title,
            'summary' => TranslationSync::pick($article->translations, $locale, 'summary', $article->summary),
            'type' => ['value' => $article->article_type->value, 'label' => __($article->article_type->label())],
            'is_featured' => $article->is_featured,
            'has_video' => self::videoEmbedUrl($article->video_url) !== null,
            'published_at' => DateValueFormatter::toIso8601String($article->published_at),
            'url' => $this->url($article, $locale),
            'image' => $image === null ? null : ['url' => $image->url(), 'alt' => (string) ($image->alt ?: $title)],
            'category' => $article->category === null ? null : $this->categoryLink($article->category, $locale),
            'tags' => $article->tags
                ->map(fn (ContentTag $tag): array => [
                    'slug' => (string) $tag->slug,
                    'name' => (string) TranslationSync::pick($tag->translations, $locale, 'name', $tag->name),
                    'url' => StorefrontUrl::route('website.articles.index', ['locale' => $locale, 'tag' => $tag->slug], false),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array{slug: string, name: string, url: string}
     */
    public function categoryLink(ContentCategory $category, string $locale): array
    {
        return [
            'slug' => (string) $category->slug,
            'name' => (string) TranslationSync::pick($category->translations, $locale, 'name', $category->name),
            'url' => StorefrontUrl::route('website.articles.index', ['locale' => $locale, 'category' => $category->slug], false),
        ];
    }
}
