<?php

namespace Database\Seeders\Storefront;

use App\Enums\NavigationLinkType;
use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Demo header and footer menus linking to the seeded blog and CMS pages. Items are matched by
 * menu + label, so re-running updates them in place; links whose target does not exist are skipped.
 */
class StorefrontNavigationSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            'header' => [
                ['label' => 'Services', 'type' => NavigationLinkType::Page, 'target' => 'services'],
                ['label' => 'Our work', 'type' => NavigationLinkType::Page, 'target' => 'our-work'],
                ['label' => 'Journal', 'type' => NavigationLinkType::Articles],
                ['label' => 'About', 'type' => NavigationLinkType::Page, 'target' => 'about'],
                ['label' => 'Contact', 'type' => NavigationLinkType::Page, 'target' => 'contact'],
            ],
            'footer' => [
                ['label' => 'About us', 'type' => NavigationLinkType::Page, 'target' => 'about'],
                ['label' => 'FAQ', 'type' => NavigationLinkType::Page, 'target' => 'faq'],
                ['label' => 'How we work', 'type' => NavigationLinkType::Page, 'target' => 'how-we-work'],
                ['label' => 'Contact us', 'type' => NavigationLinkType::Page, 'target' => 'contact'],
                ['label' => 'Privacy policy', 'type' => NavigationLinkType::Page, 'target' => 'privacy-policy'],
                ['label' => 'Terms & conditions', 'type' => NavigationLinkType::Page, 'target' => 'terms-and-conditions'],
                ['label' => 'Instagram', 'type' => NavigationLinkType::Url, 'url' => 'https://www.instagram.com/', 'new_tab' => true],
            ],
        ];

        foreach ($menus as $menu => $items) {
            foreach ($items as $position => $item) {
                $linkableId = $this->linkableId($item['type'], $item['target'] ?? null);

                if (isset($item['target']) && $linkableId === null) {
                    continue;
                }

                $navigationItem = NavigationItem::query()->updateOrCreate(
                    ['menu' => $menu, 'label' => $item['label']],
                    [
                        'link_type' => $item['type'],
                        'url' => $item['url'] ?? null,
                        'linkable_id' => $linkableId,
                        'sort_order' => $position + 1,
                        'open_in_new_tab' => $item['new_tab'] ?? false,
                        'is_active' => true,
                    ],
                );

                $navigationItem->translations()->updateOrCreate(['locale' => 'en'], ['label' => $item['label']]);
            }
        }
    }

    private function linkableId(NavigationLinkType $type, ?string $slug): ?int
    {
        if ($slug === null) {
            return null;
        }

        $id = match ($type) {
            NavigationLinkType::Page => Page::query()->where('slug', $slug)->value('id'),
            default => null,
        };

        return $id === null ? null : (int) $id;
    }
}
