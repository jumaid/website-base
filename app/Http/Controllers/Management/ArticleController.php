<?php

namespace App\Http\Controllers\Management;

use App\Enums\ArticleType;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Management\ArticleUpsertRequest;
use App\Models\Article;
use App\Models\ContentCategory;
use App\Models\ContentTag;
use App\Services\ContentPublishingService;
use App\Support\CmsContentPayload;
use App\Support\Pagination;
use App\Support\TranslationSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Blog articles, tutorials, videos, and stories (CMS-001, CMS-004, CMS-006).
 */
class ArticleController extends Controller
{
    public function __construct(private readonly ContentPublishingService $publishingService) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();
        $type = $request->string('type')->toString();
        $categoryId = $request->integer('category');
        $tagId = $request->integer('tag');

        $articles = Article::query()
            ->with(['translations', 'websiteData.translations', 'category:id,name', 'tags:id,name'])
            ->when($search !== '', fn ($query) => $query->where(function ($innerQuery) use ($search): void {
                $innerQuery
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%");
            }))
            ->when(ContentStatus::tryFrom($status) !== null, fn ($query) => $query->where('status', $status))
            ->when(ArticleType::tryFrom($type) !== null, fn ($query) => $query->where('article_type', $type))
            ->when($categoryId > 0, fn ($query) => $query->where('content_category_id', $categoryId))
            ->when($tagId > 0, fn ($query) => $query->whereHas('tags', fn ($tagQuery) => $tagQuery->whereKey($tagId)))
            ->latest('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString()
            ->through(fn (Article $article): array => $this->articlePayload($article));

        return Inertia::render('management/Cms/Articles/Index', [
            'articles' => $articles,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'type' => $type,
                'category' => $categoryId > 0 ? (string) $categoryId : '',
                'tag' => $tagId > 0 ? (string) $tagId : '',
            ],
            'permissions' => CmsContentPayload::permissions($request->user()),
            ...$this->formProps(),
        ]);
    }

    public function show(Request $request, Article $article): Response
    {
        $article->load([
            'translations',
            'websiteData.translations',
            'category:id,name',
            'tags:id,name',
            'mediaAssets',
        ]);

        return Inertia::render('management/Cms/Articles/Show', [
            'article' => [
                ...$this->articlePayload($article),
                'images' => CmsContentPayload::images($article->mediaAssets),
            ],
            'permissions' => CmsContentPayload::permissions($request->user()),
            ...$this->formProps(),
        ]);
    }

    public function store(ArticleUpsertRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $article = DB::transaction(function () use ($validated): Article {
            $article = Article::query()->create($this->attributes(null, $validated));

            $this->syncRelations($article, $validated);

            return $article;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Article created.')]);

        return to_route('cms.articles.show', $article);
    }

    public function update(ArticleUpsertRequest $request, Article $article): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($article, $validated): void {
            $article->update($this->attributes($article, $validated));

            $this->syncRelations($article, $validated);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Article updated.')]);

        return back();
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Article deleted.')]);

        return to_route('cms.articles.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function articlePayload(Article $article): array
    {
        return [
            ...CmsContentPayload::content($article),
            'article_type' => $article->article_type->value,
            'article_type_label' => $article->article_type->label(),
            'content_category_id' => $article->content_category_id,
            'category' => $article->category === null ? null : [
                'id' => $article->category->id,
                'name' => $article->category->name,
            ],
            'tags' => $article->tags->map(fn (ContentTag $tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
            ])->values()->all(),
            'tag_ids' => $article->tags->pluck('id')->all(),
            'video_url' => $article->video_url,
            'is_featured' => $article->is_featured,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(): array
    {
        return [
            ...CmsContentPayload::formProps(),
            'type_options' => ArticleType::options(),
            'category_options' => ContentCategory::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (ContentCategory $category): array => ['value' => $category->id, 'label' => $category->name])
                ->values(),
            'tag_options' => ContentTag::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (ContentTag $tag): array => ['value' => $tag->id, 'label' => $tag->name])
                ->values(),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(?Article $article, array $validated): array
    {
        return [
            'slug' => (string) $validated['slug'],
            'article_type' => (string) $validated['article_type'],
            'content_category_id' => $validated['content_category_id'] ?? null,
            'title' => (string) $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'body' => $validated['body'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'is_featured' => (bool) $validated['is_featured'],
            ...$this->publishingService->resolveStatusAttributes(
                $article,
                ContentStatus::from((string) $validated['status']),
                $validated['published_at'] ?? null,
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncRelations(Article $article, array $validated): void
    {
        TranslationSync::sync($article->translations(), $validated['translations'] ?? [], ['title', 'summary', 'body']);

        /** @var list<int> $tagIds */
        $tagIds = array_map('intval', $validated['tag_ids'] ?? []);
        $article->tags()->sync($tagIds);
    }
}
