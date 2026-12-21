<?php

use App\Enums\NavigationLinkType;
use App\Models\Language;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\StorefrontSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();

    Language::query()->create([
        'code' => 'en',
        'name' => 'English',
        'native_name' => 'English',
        'is_rtl' => false,
        'is_active' => true,
        'is_default' => true,
    ]);

    foreach (['cms.view', 'cms.create', 'cms.update', 'cms.delete', 'cms.manage'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $this->manager = User::factory()->create(['is_backend_user' => true]);
    $this->manager->givePermissionTo(['cms.view', 'cms.create', 'cms.update', 'cms.delete', 'cms.manage']);
});

test('storefront settings page renders defaults before anything is saved', function (): void {
    $this->actingAs($this->manager)
        ->get(route('storefront.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Storefront/Settings/Edit')
            ->where('settings.announcement_enabled', false)
            ->where('can_manage', true));
});

test('storefront settings save announcement, contacts and translations', function (): void {
    $this->actingAs($this->manager)
        ->patch(route('storefront.settings.update'), [
            'announcement_enabled' => true,
            'contact_email' => 'hello@example.com',
            'instagram_url' => 'https://instagram.com/example',
            'translations' => [
                ['locale' => 'en', 'announcement_text' => 'Low season rates are open', 'footer_about' => 'Island stays in the Maldives'],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('storefront.settings.edit'));

    $settings = StorefrontSetting::query()->sole();

    expect($settings->announcement_enabled)->toBeTrue()
        ->and($settings->contact_email)->toBe('hello@example.com')
        ->and($settings->translations()->sole()->announcement_text)->toBe('Low season rates are open');
});

test('storefront settings require cms manage permission to update', function (): void {
    $viewer = User::factory()->create(['is_backend_user' => true]);
    $viewer->givePermissionTo('cms.view');

    $this->actingAs($viewer)
        ->patch(route('storefront.settings.update'), ['announcement_enabled' => false])
        ->assertForbidden();
});

test('navigation items link to pages and validate their target', function (): void {
    $page = Page::query()->create(['title' => 'FAQ', 'slug' => 'faq']);

    $this->actingAs($this->manager)
        ->post(route('storefront.navigation.store'), [
            'menu' => 'header',
            'link_type' => 'page',
            'linkable_id' => 999,
            'sort_order' => 10,
            'open_in_new_tab' => false,
            'is_active' => true,
            'translations' => [['locale' => 'en', 'label' => 'FAQ']],
        ])
        ->assertSessionHasErrors('linkable_id');

    $this->actingAs($this->manager)
        ->post(route('storefront.navigation.store'), [
            'menu' => 'header',
            'link_type' => 'page',
            'linkable_id' => $page->id,
            'url' => 'ignored',
            'sort_order' => 10,
            'open_in_new_tab' => false,
            'is_active' => true,
            'translations' => [['locale' => 'en', 'label' => 'FAQ']],
        ])
        ->assertSessionHasNoErrors();

    $item = NavigationItem::query()->sole();

    expect($item->label)->toBe('FAQ')
        ->and($item->link_type)->toBe(NavigationLinkType::Page)
        ->and($item->url)->toBeNull()
        ->and($item->linkableLabel())->toBe('FAQ');

    $this->actingAs($this->manager)
        ->get(route('storefront.navigation.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('management/Storefront/Navigation/Index')
            ->has('menus.header', 1)
            ->has('menus.footer', 0));

    $this->actingAs($this->manager)->delete(route('storefront.navigation.destroy', $item))->assertSessionHasNoErrors();
    expect(NavigationItem::query()->count())->toBe(0);
});

test('custom url navigation items need a url', function (): void {
    $this->actingAs($this->manager)
        ->post(route('storefront.navigation.store'), [
            'menu' => 'footer',
            'link_type' => 'url',
            'sort_order' => 0,
            'open_in_new_tab' => true,
            'is_active' => true,
            'translations' => [['locale' => 'en', 'label' => 'Instagram']],
        ])
        ->assertSessionHasErrors('url');
});
