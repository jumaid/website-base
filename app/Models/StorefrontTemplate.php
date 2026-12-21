<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use App\Models\Concerns\HasBuilderLayout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Shared fixed-slot layout for a storefront page type (blog, article).
 *
 * @property string $key
 */
#[Fillable([
    'key',
    'draft_layout',
    'published_layout',
    'layout_publish_at',
    'layout_published_at',
])]
class StorefrontTemplate extends Model
{
    use Auditable;
    use FlushesStorefrontCache;
    use HasBuilderLayout;

    public const array KEYS = ['blog', 'article'];

    public static function forKey(string $key): self
    {
        return self::query()->firstOrCreate(['key' => $key]);
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /**
     * @return MorphMany<ContentVersion, $this>
     */
    public function versions(): MorphMany
    {
        return $this->morphMany(ContentVersion::class, 'contentable');
    }
}
