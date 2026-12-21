<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use App\Models\Concerns\HasBuilderLayout;
use App\Models\Concerns\HasContentStatus;
use App\Support\SlugGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property ContentStatus $status
 * @property CarbonImmutable|null $published_at
 * @property string|null $system_key
 */
#[Fillable([
    'slug',
    'system_key',
    'title',
    'summary',
    'body',
    'status',
    'published_at',
])]
class Page extends Model
{
    use Auditable;
    use FlushesStorefrontCache;
    use HasBuilderLayout;
    use HasContentStatus;
    use SoftDeletes;

    /** System key of the homepage (cannot be deleted or unpublished). */
    public const string HOME_KEY = 'home';

    protected static function booted(): void
    {
        static::saving(function (Page $page): void {
            if (filled($page->slug)) {
                return;
            }

            $page->slug = SlugGenerator::unique(
                (string) ($page->title ?: 'page'),
                self::class,
                'slug',
                $page->id,
            );
        });

        static::deleting(function (Page $page): void {
            $page->websiteData()->delete();
        });
    }

    public function isSystem(): bool
    {
        return $this->system_key !== null;
    }

    public function isHomepage(): bool
    {
        return $this->system_key === self::HOME_KEY;
    }

    public static function homepage(): ?self
    {
        return self::query()->where('system_key', self::HOME_KEY)->first();
    }

    /**
     * @return HasMany<PageTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(PageTranslation::class);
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
}
