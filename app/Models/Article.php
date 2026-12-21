<?php

namespace App\Models;

use App\Enums\ArticleType;
use App\Enums\ContentStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use App\Models\Concerns\HasContentStatus;
use App\Support\SlugGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property ArticleType $article_type
 * @property ContentStatus $status
 * @property CarbonImmutable|null $published_at
 * @property bool $is_featured
 * @property int|null $content_category_id
 */
#[Fillable([
    'slug',
    'article_type',
    'content_category_id',
    'title',
    'summary',
    'body',
    'video_url',
    'is_featured',
    'status',
    'published_at',
])]
class Article extends Model
{
    use Auditable;
    use FlushesStorefrontCache;
    use HasContentStatus;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Article $article): void {
            if (filled($article->slug)) {
                return;
            }

            $article->slug = SlugGenerator::unique(
                (string) ($article->title ?: 'article'),
                self::class,
                'slug',
                $article->id,
            );
        });

        static::deleting(function (Article $article): void {
            $article->websiteData()->delete();
        });
    }

    /**
     * @return BelongsTo<ContentCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ContentCategory::class, 'content_category_id');
    }

    /**
     * @return BelongsToMany<ContentTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ContentTag::class)->withTimestamps();
    }

    /**
     * @return HasMany<ArticleTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ArticleTranslation::class);
    }

    /**
     * @return MorphOne<WebsiteData, $this>
     */
    public function websiteData(): MorphOne
    {
        return $this->morphOne(WebsiteData::class, 'websiteable');
    }

    /**
     * @return MorphMany<MediaAsset, $this>
     */
    public function mediaAssets(): MorphMany
    {
        return $this->morphMany(MediaAsset::class, 'attachable');
    }

    /**
     * @return MorphMany<ContentVersion, $this>
     */
    public function versions(): MorphMany
    {
        return $this->morphMany(ContentVersion::class, 'contentable');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'article_type' => ArticleType::class,
            'is_featured' => 'boolean',
        ];
    }
}
