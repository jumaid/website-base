<?php

namespace App\Services\Storefront;

use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\ContentCategory;
use App\Models\ContentTag;
use App\Support\Pagination;
use App\Support\StorefrontCache;
use App\Support\TranslationSync;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Blog listing for the storefront: filter by category, tag, type and search, newest first, paginated.
 */
class StorefrontArticleListing
{
    public function __construct(private readonly StorefrontArticlePresenter $articles) {}

    /**
     * @return array{articles: array<string, mixed>, featured: array<string, mixed>|null, filters: array<string, mixed>, facets: array<string, mixed>}
     */
    public function list(Request $request, string $locale, int $perPage, bool $withFeatured): array
    {
        $filters = [
            'q' => str($request->string('q')->toString())->trim()->limit(100, '')->value(),
            'category' => $request->string('category')->trim()->toString() ?: null,
            'tag' => $request->string('tag')->trim()->toString() ?: null,
            'type' => ArticleType::tryFrom($request->string('type')->toString())?->value,
        ];

        $isFiltered = $filters['q'] !== '' || $filters['category'] !== null || $filters['tag'] !== null || $filters['type'] !== null;

        $featured = null;

        if ($withFeatured && ! $isFiltered && $request->integer('page', 1) <= 1) {
            $featuredArticle = $this->articles->visibleQuery()
                ->with($this->articles->cardRelations())
                ->where('is_featured', true)
                ->latest('published_at')
                ->first();

            $featured = $featuredArticle === null ? null : $this->articles->cards([$featuredArticle], $locale)[0];
        }

        $query = $this->articles->visibleQuery()
            ->with($this->articles->cardRelations())
            ->when($featured !== null, fn (Builder $query) => $query->whereKeyNot($featured['id']))
            ->when($filters['category'] !== null, fn (Builder $query) => $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['category'])))
            ->when($filters['tag'] !== null, fn (Builder $query) => $query->whereHas('tags', fn (Builder $tag) => $tag->where('slug', $filters['tag'])))
            ->when($filters['type'] !== null, fn (Builder $query) => $query->where('article_type', $filters['type']))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['q']).'%';

                $query->where(fn (Builder $inner) => $inner
                    ->where('title', 'like', $term)
                    ->orWhere('summary', 'like', $term)
                    ->orWhereHas('translations', fn (Builder $translations) => $translations
                        ->where('title', 'like', $term)
                        ->orWhere('summary', 'like', $term)));
            })
            ->latest('published_at')
            ->latest('id');

        /** @var LengthAwarePaginator<int, Article> $paginator */
        $paginator = $query->paginate($perPage)->withQueryString();

        return [
            'articles' => Pagination::storefront($paginator, $this->articles->cards($paginator->items(), $locale)),
            'featured' => $featured,
            'filters' => $filters,
            'facets' => $this->facets($locale),
        ];
    }

    /**
     * Categories and tags that have visible articles, plus article types. Cached per locale.
     *
     * @return array<string, mixed>
     */
    private function facets(string $locale): array
    {
        return StorefrontCache::remember("article-facets:{$locale}", fn (): array => [
            'categories' => ContentCategory::query()
                ->with('translations')
                ->whereHas('articles', fn (Builder $query) => $query->publiclyVisible())
                ->orderBy('name')
                ->get()
                ->map(fn (ContentCategory $category): array => $this->articles->categoryLink($category, $locale))
                ->values()
                ->all(),
            'tags' => ContentTag::query()
                ->with('translations')
                ->whereHas('articles', fn (Builder $query) => $query->publiclyVisible())
                ->orderBy('name')
                ->get()
                ->map(fn (ContentTag $tag): array => [
                    'slug' => (string) $tag->slug,
                    'name' => (string) TranslationSync::pick($tag->translations, $locale, 'name', $tag->name),
                ])
                ->values()
                ->all(),
            'types' => collect(ArticleType::cases())
                ->map(fn (ArticleType $type): array => ['value' => $type->value, 'label' => __($type->label())])
                ->values()
                ->all(),
        ]);
    }
}
