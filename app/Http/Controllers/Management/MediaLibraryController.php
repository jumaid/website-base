<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\MediaAssetStoreRequest;
use App\Http\Requests\Management\MediaAssetUpdateRequest;
use App\Models\MediaAsset;
use App\Services\MediaLibraryService;
use App\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Reusable media library: upload images once, give them alt text and pick them anywhere
 * (builder blocks, storefront logo, page/article images).
 */
class MediaLibraryController extends Controller
{
    public function __construct(private readonly MediaLibraryService $library) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        $assets = $this->library->libraryQuery($search)
            ->paginate(Pagination::perPage($request, 24))
            ->withQueryString()
            ->through(fn (MediaAsset $asset): array => [
                ...$this->library->present($asset),
                'created_at' => $asset->created_at?->toIso8601String(),
            ]);

        return Inertia::render('management/Media/Index', [
            'assets' => $assets,
            'filters' => ['search' => $search],
            'permissions' => [
                'can_upload' => $request->user()?->can('cms.create') || $request->user()?->can('cms.update'),
                'can_update' => $request->user()?->can('cms.update') ?? false,
                'can_delete' => $request->user()?->can('cms.delete') ?? false,
            ],
        ]);
    }

    /**
     * JSON list for the media picker modal.
     */
    public function picker(Request $request): JsonResponse
    {
        $assets = $this->library->libraryQuery($request->string('search')->trim()->toString())
            ->paginate(24);

        return response()->json([
            'data' => collect($assets->items())->map(fn (MediaAsset $asset): array => $this->library->present($asset))->values(),
            'current_page' => $assets->currentPage(),
            'last_page' => $assets->lastPage(),
        ]);
    }

    public function store(MediaAssetStoreRequest $request): RedirectResponse|JsonResponse
    {
        $assets = collect($request->file('images', []))
            ->filter(fn ($file): bool => $file instanceof UploadedFile)
            ->map(fn (UploadedFile $file): MediaAsset => $this->library->upload($file, $request->string('alt')->trim()->value() ?: null));

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $assets->map(fn (MediaAsset $asset): array => $this->library->present($asset))->values(),
            ], 201);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{1} Image uploaded.|[2,*] :count images uploaded.', $assets->count())]);

        return back();
    }

    public function update(MediaAssetUpdateRequest $request, MediaAsset $mediaAsset): RedirectResponse
    {
        $this->library->updateDetails($mediaAsset, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Image details saved.')]);

        return back();
    }

    public function destroy(MediaAsset $mediaAsset): RedirectResponse
    {
        try {
            $this->library->deleteFromLibrary($mediaAsset);
        } catch (RuntimeException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Image deleted.')]);

        return back();
    }
}
