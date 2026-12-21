<?php

use App\Models\Language;
use App\Models\Page;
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

    Language::query()->create([
        'code' => 'dv',
        'name' => 'Dhivehi',
        'native_name' => 'ދިވެހި',
        'is_rtl' => true,
        'is_active' => true,
        'is_default' => false,
    ]);
});

test('cms pages index is displayed for users with cms view permission', function (): void {
    Permission::findOrCreate('cms.view', 'web');

    $user = User::factory()->create(['is_backend_user' => true]);
    $user->givePermissionTo('cms.view');

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('cms.pages.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Cms/Pages/Index')
            ->has('pages')
            ->where('default_locale', 'en'));
});

test('cms page can be created with translations', function (): void {
    Permission::findOrCreate('cms.create', 'web');
    Permission::findOrCreate('cms.approve', 'web');

    $user = User::factory()->create(['is_backend_user' => true]);
    $user->givePermissionTo(['cms.create', 'cms.approve']);

    $response = $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('cms.pages.store'), [
            'slug' => 'about-us',
            'title' => 'About us',
            'summary' => 'Our story',
            'body' => 'Body content',
            'status' => 'published',
            'translations' => [
                [
                    'locale' => 'en',
                    'title' => 'About us',
                    'summary' => 'Our story',
                    'body' => 'Body content',
                ],
                [
                    'locale' => 'dv',
                    'title' => 'ބީޑް އާ ދަނޑަށް',
                    'summary' => 'ތައާރަފު',
                    'body' => 'ބޮޑު މައުލޫމާތު',
                ],
            ],
        ]);

    $response->assertSessionHasNoErrors();

    $page = Page::query()->where('slug', 'about-us')->firstOrFail();

    $response->assertRedirect(route('cms.pages.show', $page));

    expect($page->title)->toBe('About us');
    expect($page->translations()->where('locale', 'dv')->exists())->toBeTrue();
});

test('cms page can be deleted', function (): void {
    Permission::findOrCreate('cms.delete', 'web');

    $user = User::factory()->create(['is_backend_user' => true]);
    $user->givePermissionTo('cms.delete');

    $page = Page::query()->create([
        'slug' => 'returns',
        'title' => 'Returns Policy',
        'summary' => 'Returns summary',
        'body' => 'Returns body',
        'status' => 'draft',
    ]);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('cms.pages.destroy', $page))
        ->assertRedirect(route('cms.pages.index'));

    expect(Page::query()->whereKey($page->id)->exists())->toBeFalse();
});
