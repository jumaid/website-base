<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\ContentTaxonomyUpsertRequest;
use App\Models\ContentCategory;
use App\Models\ContentTag;
use App\Support\CmsContentPayload;
use App\Support\Pagination;
use App\Support\TranslationSync;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Blog/content categories and tags (CMS-004). `{taxonomy}` is `categories` or `tags`.
 */
class ContentTaxonomyController extends Controller
{
    public function index(Request $request, string $taxonomy): Response
    {
        $search = $request->string('search')->toString();
        $modelClass = $this->modelClass($taxonomy);
        $isCategory = $modelClass === ContentCategory::class;

        $records = $modelClass::query()
            ->with('translations')
            ->withCount('articles')
            ->when($search !== '', fn ($query) => $query->where(fn ($innerQuery) => $innerQuery
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(Pagination::perPage($request, 25))
            ->withQueryString()
            ->through(fn (ContentCategory|ContentTag $record): array => [
                'id' => $record->id,
                'slug' => $record->slug,
                'name' => $record->name,
                'description' => $record instanceof ContentCategory ? $record->description : null,
                'articles_count' => (int) $record->getAttribute('articles_count'),
                'translations' => $record->translations->map(fn (Model $translation): array => [
                    'locale' => $translation->getAttribute('locale'),
                    'name' => $translation->getAttribute('name'),
                    'description' => $isCategory ? $translation->getAttribute('description') : null,
                ])->values()->all(),
            ]);

        return Inertia::render('management/Cms/Taxonomies/Index', [
            'taxonomy' => $taxonomy,
            'records' => $records,
            'filters' => ['search' => $search],
            'permissions' => CmsContentPayload::permissions($request->user()),
            ...CmsContentPayload::formProps(),
        ]);
    }

    public function store(ContentTaxonomyUpsertRequest $request, string $taxonomy): RedirectResponse
    {
        $modelClass = $this->modelClass($taxonomy);
        $validated = $request->validated();

        DB::transaction(function () use ($modelClass, $validated, $request): void {
            $record = $modelClass::query()->create($this->attributes($validated, $request->hasDescription()));
            TranslationSync::sync($record->translations(), $validated['translations'] ?? [], $this->fields($request));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':label created.', ['label' => $this->label($taxonomy)])]);

        return to_route('cms.taxonomies.index', $taxonomy);
    }

    public function update(ContentTaxonomyUpsertRequest $request, string $taxonomy, int $record): RedirectResponse
    {
        $model = $this->modelClass($taxonomy)::query()->findOrFail($record);
        $validated = $request->validated();

        DB::transaction(function () use ($model, $validated, $request): void {
            $model->update($this->attributes($validated, $request->hasDescription()));
            TranslationSync::sync($model->translations(), $validated['translations'] ?? [], $this->fields($request));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':label updated.', ['label' => $this->label($taxonomy)])]);

        return back();
    }

    public function destroy(string $taxonomy, int $record): RedirectResponse
    {
        $model = $this->modelClass($taxonomy)::query()->findOrFail($record);

        DB::transaction(function () use ($model): void {
            if ($model instanceof ContentCategory) {
                $model->articles()->update(['content_category_id' => null]);
            } else {
                $model->articles()->detach();
            }

            $model->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':label deleted.', ['label' => $this->label($taxonomy)])]);

        return to_route('cms.taxonomies.index', $taxonomy);
    }

    /**
     * @return class-string<ContentCategory|ContentTag>
     */
    private function modelClass(string $taxonomy): string
    {
        return match ($taxonomy) {
            'categories' => ContentCategory::class,
            'tags' => ContentTag::class,
            default => abort(404),
        };
    }

    private function label(string $taxonomy): string
    {
        return $taxonomy === 'tags' ? 'Tag' : 'Category';
    }

    /**
     * @return list<string>
     */
    private function fields(ContentTaxonomyUpsertRequest $request): array
    {
        return $request->hasDescription() ? ['name', 'description'] : ['name'];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated, bool $hasDescription): array
    {
        return [
            'slug' => (string) $validated['slug'],
            'name' => (string) $validated['name'],
            ...($hasDescription ? ['description' => $validated['description'] ?? null] : []),
        ];
    }
}
