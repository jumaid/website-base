<?php

use App\Models\Article;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Support\StorefrontUrl;
use Database\Seeders\StorefrontDemoSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('public');

    $this->seed(StorefrontDemoSeeder::class);
});

test('the demo website renders the homepage, menus, pages and blog', function (): void {
    $this->get(StorefrontUrl::route('website.home', ['locale' => 'en']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Home')
            ->has('sections', 5)
            ->has('storefront.navigation.header', 5)
            ->has('storefront.navigation.footer', 7));

    $this->get(StorefrontUrl::route('website.pages.show', ['locale' => 'en', 'slug' => 'faq']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('website/PageShow')->where('sections.0.type', 'faq'));

    $this->get(StorefrontUrl::route('website.articles.index', ['locale' => 'en']))->assertOk();
    $this->get(StorefrontUrl::route('website.articles.show', ['locale' => 'en', 'slug' => 'how-to-plan-your-project']))->assertOk();
});

test('seeding the demo again does not duplicate content', function (): void {
    $this->seed(StorefrontDemoSeeder::class);

    expect(Page::query()->publiclyVisible()->whereNull('system_key')->count())->toBe(8)
        ->and(Article::query()->publiclyVisible()->count())->toBe(5)
        ->and(NavigationItem::query()->count())->toBe(12);
});

test('the demo customer can sign in to their account', function (): void {
    $this->post(StorefrontUrl::route('website.account.login.store'), ['email' => 'customer@example.com', 'password' => 'password']);

    $this->assertAuthenticated();

    $this->get(StorefrontUrl::route('website.account.index', ['locale' => 'en']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('website/Account/Index')->where('customer.email', 'customer@example.com'));
});
