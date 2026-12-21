<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'navigation_item_id',
    'locale',
    'label',
])]
class NavigationItemTranslation extends Model
{
    use Auditable;
    use FlushesStorefrontCache;

    /**
     * @return BelongsTo<NavigationItem, $this>
     */
    public function navigationItem(): BelongsTo
    {
        return $this->belongsTo(NavigationItem::class, 'navigation_item_id');
    }
}
