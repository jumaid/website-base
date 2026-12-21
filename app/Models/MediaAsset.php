<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use App\Services\MediaLibraryService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * An uploaded file. Rows without an attachable are media-library items; attached rows belong to a page/article
 * (several rows may share one file — see {@see MediaLibraryService}).
 *
 * @property string $disk
 * @property string $path
 * @property string|null $name
 * @property string|null $mime_type
 * @property int|null $size
 * @property string|null $alt
 * @property bool $is_primary
 * @property int $sort_order
 */
#[Fillable([
    'attachable_type',
    'attachable_id',
    'disk',
    'path',
    'name',
    'mime_type',
    'size',
    'alt',
    'is_primary',
    'sort_order',
])]
class MediaAsset extends Model
{
    use Auditable;
    use FlushesStorefrontCache;
    use SoftDeletes;

    /**
     * @return MorphTo<Model, $this>
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
