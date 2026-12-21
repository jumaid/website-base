<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'canonical_url',
    'social_image_url',
    'robots_noindex',
    'robots_nofollow',
    'is_published',
    'published_at',
])]
class WebsiteData extends Model
{
    use Auditable;
    use FlushesStorefrontCache;

    /**
     * @return MorphTo<Model, $this>
     */
    public function websiteable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<WebsiteDataTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(WebsiteDataTranslation::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'robots_noindex' => 'boolean',
            'robots_nofollow' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
