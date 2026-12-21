<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'content_tag_id',
    'locale',
    'name',
])]
class ContentTagTranslation extends Model
{
    use Auditable;
    use FlushesStorefrontCache;

    /**
     * @return BelongsTo<ContentTag, $this>
     */
    public function tag(): BelongsTo
    {
        return $this->belongsTo(ContentTag::class, 'content_tag_id');
    }
}
