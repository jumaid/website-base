<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'website_data_id',
    'locale',
    'page_title',
    'meta_title',
    'meta_description',
    'og_title',
    'og_description',
    'excerpt',
])]
class WebsiteDataTranslation extends Model
{
    use Auditable;
    use FlushesStorefrontCache;

    /**
     * @return BelongsTo<WebsiteData, $this>
     */
    public function websiteData(): BelongsTo
    {
        return $this->belongsTo(WebsiteData::class);
    }
}
