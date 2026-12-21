<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\ContentImageAttachRequest;
use App\Http\Requests\Management\ContentImageStoreRequest;
use App\Models\Article;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Services\MediaLibraryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Featured/gallery images for CMS pages and articles, stored as polymorphic media assets (CMS-004).
 * Images can be uploaded or picked from the media library.
 */
class ContentImageController extends Controller
{
    public function __construct(private readonly MediaLibraryService $library) {}

    public function store(ContentImageStoreRequest $request, string $contentType, int $contentId): RedirectResponse
    {
        $content = $this->resolveContent($contentType, $contentId);
        $image = $request->file('image');

        if (! $image instanceof UploadedFile) {
            return back();
        }

        DB::transaction(function () use ($request, $content, $image, $contentType): void {
            $asset = $this->library->upload($image, $request->string('alt')->trim()->value() ?: null, $content, "cms/{$contentType}s");
            $asset->update($this->placementAttributes($content));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Image uploaded.')]);

        return back();
    }

    public function attach(ContentImageAttachRequest $request, string $contentType, int $contentId): RedirectResponse
    {
        $content = $this->resolveContent($contentType, $contentId);
        $source = MediaAsset::query()->findOrFail($request->integer('media_id'));

        DB::transaction(function () use ($content, $source): void {
            $this->library->attachCopy($source, $content, $this->placementAttributes($content));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Image added from the media library.')]);

        return back();
    }

    public function setPrimary(MediaAsset $mediaAsset): RedirectResponse
    {
        $this->ensureContentAsset($mediaAsset);

        DB::transaction(function () use ($mediaAsset): void {
            MediaAsset::query()
                ->where('attachable_type', $mediaAsset->attachable_type)
                ->where('attachable_id', $mediaAsset->attachable_id)
                ->whereKeyNot($mediaAsset->id)
                ->update(['is_primary' => false]);

            $mediaAsset->update(['is_primary' => true]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Featured image updated.')]);

        return back();
    }

    public function destroy(MediaAsset $mediaAsset): RedirectResponse
    {
        $this->ensureContentAsset($mediaAsset);

        DB::transaction(function () use ($mediaAsset): void {
            $wasPrimary = $mediaAsset->is_primary;
            $this->library->detach($mediaAsset);

            if ($wasPrimary) {
                MediaAsset::query()
                    ->where('attachable_type', $mediaAsset->attachable_type)
                    ->where('attachable_id', $mediaAsset->attachable_id)
                    ->orderBy('sort_order')
                    ->first()
                    ?->update(['is_primary' => true]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Image deleted.')]);

        return back();
    }

    /**
     * First image becomes the featured one; others go to the end.
     *
     * @return array{is_primary: bool, sort_order: int}
     */
    private function placementAttributes(Page|Article $content): array
    {
        return [
            'is_primary' => ! $content->mediaAssets()->where('is_primary', true)->exists(),
            'sort_order' => ((int) $content->mediaAssets()->max('sort_order')) + 1,
        ];
    }

    private function resolveContent(string $contentType, int $contentId): Page|Article
    {
        return match ($contentType) {
            'page' => Page::query()->findOrFail($contentId),
            'article' => Article::query()->findOrFail($contentId),
            default => abort(404),
        };
    }

    private function ensureContentAsset(MediaAsset $mediaAsset): void
    {
        abort_unless(in_array($mediaAsset->attachable_type, [(new Page)->getMorphClass(), (new Article)->getMorphClass()], true), 404);
    }
}
