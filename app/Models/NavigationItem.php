<?php

namespace App\Models;

use App\Enums\NavigationLinkType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A storefront header/footer menu link (custom URL or a link to a page, category or listing).
 *
 * @property NavigationLinkType $link_type
 * @property int|null $linkable_id
 * @property int $sort_order
 * @property bool $open_in_new_tab
 * @property bool $is_active
 */
#[Fillable([
    'menu',
    'label',
    'link_type',
    'url',
    'linkable_id',
    'sort_order',
    'open_in_new_tab',
    'is_active',
])]
class NavigationItem extends Model
{
    use Auditable;
    use FlushesStorefrontCache;

    public const array MENUS = ['header', 'footer'];

    /**
     * @return HasMany<NavigationItemTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(NavigationItemTranslation::class);
    }

    /**
     * Display name of the linked record, for admin listings.
     */
    public function linkableLabel(): ?string
    {
        if ($this->linkable_id === null) {
            return null;
        }

        return match ($this->link_type) {
            NavigationLinkType::Page => Page::query()->whereKey($this->linkable_id)->value('title'),
            NavigationLinkType::ContentCategory => ContentCategory::query()->whereKey($this->linkable_id)->value('name'),
            default => null,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'link_type' => NavigationLinkType::class,
            'linkable_id' => 'integer',
            'sort_order' => 'integer',
            'open_in_new_tab' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
