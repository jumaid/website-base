<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Single-row site-wide storefront configuration: announcement bar, header logo, footer text and contact/social links.
 * Page content (hero, featured items, blocks) belongs to the website builder.
 *
 * @property bool $announcement_enabled
 * @property string|null $logo_url
 * @property bool $header_sticky
 */
#[Fillable([
    'announcement_enabled',
    'logo_url',
    'header_sticky',
    'contact_email',
    'contact_phone',
    'whatsapp_number',
    'instagram_url',
    'facebook_url',
    'tiktok_url',
])]
class StorefrontSetting extends Model
{
    use Auditable;
    use FlushesStorefrontCache;

    /** Per-locale fields stored in `storefront_setting_translations`. */
    public const array TRANSLATABLE_FIELDS = ['announcement_text', 'footer_about'];

    public static function current(): self
    {
        return self::query()->with('translations')->first() ?? new self([
            'announcement_enabled' => false,
            'header_sticky' => true,
        ]);
    }

    /**
     * @return HasMany<StorefrontSettingTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(StorefrontSettingTranslation::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'announcement_enabled' => 'boolean',
            'header_sticky' => 'boolean',
        ];
    }
}
