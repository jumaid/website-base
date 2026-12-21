<?php

namespace App\Http\Controllers\Management;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Management\PageUpsertRequest;
use App\Models\Page;
use App\Services\ContentPublishingService;
use App\Support\CmsContentPayload;
use App\Support\Pagination;
use App\Support\TranslationSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function __construct(private readonly ContentPublishingService $publishingService) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $pages = Page::query()
            ->with([
                'translations:id,page_id,locale,title,summary,body',
                'websiteData.translations',
            ])
            ->when($search !== '', fn ($query) => $query->where(function ($innerQuery) use ($search): void {
                $innerQuery
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhereHas('translations', fn ($translationQuery) => $translationQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('summary', 'like', "%{$search}%"));
            }))
            ->when(ContentStatus::tryFrom($status) !== null, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString()
            ->through(fn (Page $page): array => CmsContentPayload::content($page));

        return Inertia::render('management/Cms/Pages/Index', [
            'pages' => $pages,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'permissions' => CmsContentPayload::permissions($request->user()),
            ...CmsContentPayload::formProps(),
        ]);
    }

    public function show(Request $request, Page $page): Response
    {
        $page->load(['translations', 'websiteData.translations', 'mediaAssets']);

        return Inertia::render('management/Cms/Pages/Show', [
            'pageItem' => [
                ...CmsContentPayload::content($page),
                'images' => CmsContentPayload::images($page->mediaAssets),
            ],
            'permissions' => CmsContentPayload::permissions($request->user()),
            ...CmsContentPayload::formProps(),
        ]);
    }

    public function store(PageUpsertRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $page = DB::transaction(function () use ($validated): Page {
            $page = Page::query()->create($this->pagePayload(null, $validated));

            TranslationSync::sync($page->translations(), $validated['translations'] ?? [], ['title', 'summary', 'body']);

            return $page;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page created.')]);

        return to_route('cms.pages.show', $page);
    }

    public function update(PageUpsertRequest $request, Page $page): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($page, $validated): void {
            $page->update($this->pagePayload($page, $validated));

            TranslationSync::sync($page->translations(), $validated['translations'] ?? [], ['title', 'summary', 'body']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page updated.')]);

        return back();
    }

    public function destroy(Page $page): RedirectResponse
    {
        if ($page->isSystem()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('The homepage is a system page and cannot be deleted.')]);

            return back();
        }

        $page->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page deleted.')]);

        return to_route('cms.pages.index');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function pagePayload(?Page $page, array $validated): array
    {
        return [
            'slug' => (string) $validated['slug'],
            'title' => (string) $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'body' => $validated['body'] ?? null,
            ...$this->publishingService->resolveStatusAttributes(
                $page,
                ContentStatus::from((string) $validated['status']),
                $validated['published_at'] ?? null,
            ),
        ];
    }
}
