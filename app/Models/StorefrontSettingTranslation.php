<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'storefront_setting_id',
    'locale',
    'announcement_text',
    'footer_about',
    'bank_transfer_instructions',
])]
class StorefrontSettingTranslation extends Model
{
    use Auditable;
    use FlushesStorefrontCache;

    /**
     * @return BelongsTo<StorefrontSetting, $this>
     */
    public function storefrontSetting(): BelongsTo
    {
        return $this->belongsTo(StorefrontSetting::class, 'storefront_setting_id');
    }
}
