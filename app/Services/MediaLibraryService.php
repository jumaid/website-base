<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\StorefrontSetting;
use App\Models\StorefrontTemplate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Reusable media library on top of `media_assets`. Every uploaded image (library uploads and images attached to
 * pages/articles) is a library item, listed once per stored file. Content can reuse an item without re-uploading:
 * it gets its own media-asset row pointing at the same file. A file is only deleted when nothing uses it any more.
 */
class MediaLibraryService
{
    public const string DISK = 'public';

    /**
     * One row per stored image file (the earliest asset for each path), newest first.
     *
     * @return Builder<MediaAsset>
     */
    public function libraryQuery(string $search = ''): Builder
    {
        $firstIds = MediaAsset::query()
            ->where('mime_type', 'like', 'image/%')
            ->groupBy('disk', 'path')
            ->selectRaw('MIN(id)');

        return MediaAsset::query()
            ->whereIn('id', $firstIds)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';

                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('alt', 'like', $term)
                    ->orWhere('path', 'like', $term));
            })
            ->latest('id');
    }

    /**
     * Stores an uploaded image, either as a library item or attached to a record.
     */
    public function upload(UploadedFile $file, ?string $alt = null, ?Model $attachable = null, string $directory = 'media'): MediaAsset
    {
        $path = $file->store($directory, self::DISK);

        if ($path === false) {
            throw new RuntimeException('The image could not be stored.');
        }

        return MediaAsset::query()->create([
            'attachable_type' => $attachable?->getMorphClass(),
            'attachable_id' => $attachable?->getKey(),
            'disk' => self::DISK,
            'path' => $path,
            'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: null,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'alt' => blank($alt) ? null : $alt,
            'is_primary' => false,
            'sort_order' => 0,
        ]);
    }

    /**
     * Attaches an existing library image to a record (new row, same file).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function attachCopy(MediaAsset $source, Model $attachable, array $attributes = []): MediaAsset
    {
        return MediaAsset::query()->create([
            'attachable_type' => $attachable->getMorphClass(),
            'attachable_id' => $attachable->getKey(),
            'disk' => $source->disk,
            'path' => $source->path,
            'name' => $source->name,
            'mime_type' => $source->mime_type,
            'size' => $source->size,
            'alt' => $source->alt,
            'is_primary' => false,
            'sort_order' => 0,
            ...$attributes,
        ]);
    }

    /**
     * Updates alt text / name on every asset that shares the file.
     *
     * @param  array{alt?: string|null, name?: string|null}  $attributes
     */
    public function updateDetails(MediaAsset $asset, array $attributes): void
    {
        MediaAsset::query()
            ->where('disk', $asset->disk)
            ->where('path', $asset->path)
            ->each(fn (MediaAsset $shared) => $shared->update($attributes));
    }

    /**
     * Where a library image is used: attached pages/articles and builder layouts/settings that reference its URL.
     *
     * @return array{attachments: int, layouts: int}
     */
    public function usage(MediaAsset $asset): array
    {
        $attachments = MediaAsset::query()
            ->where('disk', $asset->disk)
            ->where('path', $asset->path)
            ->whereNotNull('attachable_type')
            ->count();

        $needle = '%'.str_replace(['%', '_'], ['\%', '\_'], $asset->path).'%';

        $layouts = Page::query()
            ->where(fn (Builder $query) => $query->where('draft_layout', 'like', $needle)->orWhere('published_layout', 'like', $needle))
            ->count()
            + StorefrontTemplate::query()
                ->where(fn (Builder $query) => $query->where('draft_layout', 'like', $needle)->orWhere('published_layout', 'like', $needle))
                ->count()
            + StorefrontSetting::query()->where('logo_url', 'like', $needle)->count();

        return ['attachments' => $attachments, 'layouts' => $layouts];
    }

    /**
     * Removes a library image and its file. Refuses while pages, articles or layouts still use it.
     *
     * @throws RuntimeException
     */
    public function deleteFromLibrary(MediaAsset $asset): void
    {
        $usage = $this->usage($asset);

        if ($usage['attachments'] > 0 || $usage['layouts'] > 0) {
            throw new RuntimeException(__('This image is still used by :count page(s), article(s) or layout(s). Remove it there first.', [
                'count' => $usage['attachments'] + $usage['layouts'],
            ]));
        }

        DB::transaction(function () use ($asset): void {
            MediaAsset::query()
                ->where('disk', $asset->disk)
                ->where('path', $asset->path)
                ->get()
                ->each(fn (MediaAsset $shared) => $shared->forceDelete());
        });

        Storage::disk($asset->disk)->delete($asset->path);
    }

    /**
     * Deletes an attached asset row; the file is deleted only when no other asset row uses it.
     */
    public function detach(MediaAsset $asset): void
    {
        $asset->delete();

        $stillUsed = MediaAsset::query()
            ->where('disk', $asset->disk)
            ->where('path', $asset->path)
            ->exists();

        if (! $stillUsed) {
            Storage::disk($asset->disk)->delete($asset->path);
        }
    }

    /**
     * Picker payload for one asset.
     *
     * @return array{id: int, url: string, alt: string|null, name: string|null, size: int|null, mime_type: string|null}
     */
    public function present(MediaAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'url' => $asset->url(),
            'alt' => $asset->alt,
            'name' => $asset->name ?? pathinfo($asset->path, PATHINFO_FILENAME),
            'size' => $asset->size,
            'mime_type' => $asset->mime_type,
        ];
    }
}
