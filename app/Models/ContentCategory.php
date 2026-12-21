<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use App\Support\SlugGenerator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'slug',
    'name',
    'description',
])]
class ContentCategory extends Model
{
    use Auditable;
    use FlushesStorefrontCache;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (ContentCategory $category): void {
            if (filled($category->slug)) {
                return;
            }

            $category->slug = SlugGenerator::unique(
                (string) ($category->name ?: 'content-category'),
                self::class,
                'slug',
                $category->id,
            );
        });
    }

    /**
     * @return HasMany<ContentCategoryTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ContentCategoryTranslation::class);
    }

    /**
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
