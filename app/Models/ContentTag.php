<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use App\Support\SlugGenerator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'slug',
    'name',
])]
class ContentTag extends Model
{
    use Auditable;
    use FlushesStorefrontCache;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (ContentTag $tag): void {
            if (filled($tag->slug)) {
                return;
            }

            $tag->slug = SlugGenerator::unique(
                (string) ($tag->name ?: 'content-tag'),
                self::class,
                'slug',
                $tag->id,
            );
        });
    }

    /**
     * @return HasMany<ContentTagTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ContentTagTranslation::class);
    }

    /**
     * @return BelongsToMany<Article, $this>
     */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class)->withTimestamps();
    }
}
