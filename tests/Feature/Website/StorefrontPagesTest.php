<?php

use App\Models\Currency;
use App\Models\Language;
use App\Models\Page;
use App\Support\StorefrontUrl;
use Inertia\Testing\AssertableInertia as Assert;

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

test('storefront home renders the homepage default sections with locale alternates', function (): void {
    $this->get(StorefrontUrl::route('website.home', ['locale' => 'en']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Home')
            ->where('pageItem.is_homepage', true)
            ->where('sections.0.type', 'hero')
            ->where('storefront.locale.code', 'en')
            ->where('storefront.locale.is_rtl', false)
            ->has('storefront.alternates', 2));
});

test('storefront serves the RTL locale and rejects inactive locales', function (): void {
    $this->get(StorefrontUrl::route('website.home', ['locale' => 'dv']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('storefront.locale.is_rtl', true));

    Language::query()->where('code', 'dv')->update(['is_active' => false]);

    $this->get(StorefrontUrl::route('website.home', ['locale' => 'dv']))->assertNotFound();
});

test('the default language lives at the site root and other languages under their code', function (): void {
    expect(StorefrontUrl::route('website.articles.show', ['locale' => 'en', 'slug' => 'reef'], false))->toBe('/blog/reef')
        ->and(StorefrontUrl::route('website.articles.show', ['slug' => 'reef'], false))->toBe('/blog/reef')
        ->and(StorefrontUrl::route('website.articles.show', ['locale' => 'dv', 'slug' => 'reef'], false))->toBe('/dv/blog/reef')
        ->and(StorefrontUrl::route('website.home', ['locale' => 'dv'], false))->toBe('/dv');

    $this->get('/blog')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('storefront.locale.code', 'en')
            ->where('storefront.urls.home', '/')
            ->where('storefront.alternates.0.url', url('/blog'))
            ->where('storefront.alternates.1.url', url('/dv/blog')));

    $this->get('/dv/blog')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('storefront.locale.code', 'dv')
            ->where('storefront.urls.home', '/dv')
            ->where('storefront.urls.blog', '/dv/blog'));
});

test('default-language prefixed URLs permanently redirect to the root URL', function (): void {
    $this->get('/en')->assertStatus(301)->assertRedirect('/');
    $this->get('/en/blog?page=2')->assertStatus(301)->assertRedirect('/blog?page=2');
});

test('the storefront has its own root view, separate from the admin one', function (): void {
    $this->get('/')->assertOk()->assertViewIs('website');
    $this->get('/dv/blog')->assertOk()->assertViewIs('website');
    $this->get(route('login'))->assertOk()->assertViewIs('app');
});

test('storefront page detail renders published page content as builder sections', function (): void {
    $page = Page::query()->create([
        'slug' => 'contact',
        'title' => 'Contact Us',
        'summary' => 'Contact summary',
        'body' => '<p>Contact body</p>',
        'status' => 'published',
        'published_at' => now()->subMinute(),
    ]);

    $this->get(StorefrontUrl::route('website.pages.show', ['locale' => 'en', 'slug' => $page->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('website/PageShow')
            ->where('pageItem.slug', 'contact')
            ->where('pageItem.title', 'Contact Us')
            ->where('sections.0.type', 'rich_text'));
});

test('draft pages are not public and the homepage slug redirects home', function (): void {
    Page::query()->create(['slug' => 'secret', 'title' => 'Secret', 'status' => 'draft']);

    $this->get(StorefrontUrl::route('website.pages.show', ['locale' => 'en', 'slug' => 'secret']))->assertNotFound();

    $this->get(StorefrontUrl::route('website.pages.show', ['locale' => 'en', 'slug' => 'home']))
        ->assertRedirect(StorefrontUrl::route('website.home', ['locale' => 'en']))
        ->assertStatus(301);
});

test('sitemap lists public pages per locale with hreflang alternates and skips noindex pages', function (): void {
    Page::query()->create(['slug' => 'about', 'title' => 'About', 'status' => 'published', 'published_at' => now()->subDay()]);
    $hidden = Page::query()->create(['slug' => 'thanks', 'title' => 'Thanks', 'status' => 'published', 'published_at' => now()->subDay()]);
    $hidden->websiteData()->create(['robots_noindex' => true]);
    Page::query()->create(['slug' => 'draft', 'title' => 'Draft', 'status' => 'draft']);

    $response = $this->get(StorefrontUrl::route('website.sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $xml = $response->getContent();

    expect($xml)
        ->toContain(StorefrontUrl::route('website.pages.show', ['locale' => 'en', 'slug' => 'about']))
        ->toContain(StorefrontUrl::route('website.pages.show', ['locale' => 'dv', 'slug' => 'about']))
        ->toContain('hreflang="x-default"')
        ->not->toContain('/pages/thanks')
        ->not->toContain('/pages/draft');
});

test('visitors can switch to a supported currency only', function (): void {
    Currency::query()->create(['code' => 'MVR', 'name' => 'Rufiyaa', 'symbol' => 'Rf', 'decimal_places' => 2, 'is_base' => true, 'is_active' => true]);
    Currency::query()->create(['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'decimal_places' => 2, 'is_base' => false, 'is_active' => true]);

    $this->from(StorefrontUrl::route('website.home', ['locale' => 'en']))
        ->post(StorefrontUrl::route('website.currency.update'), ['currency' => 'EUR'])
        ->assertSessionHasErrors('currency');

    $this->from(StorefrontUrl::route('website.home', ['locale' => 'en']))
        ->post(StorefrontUrl::route('website.currency.update'), ['currency' => 'USD'])
        ->assertRedirect(StorefrontUrl::route('website.home', ['locale' => 'en']));

    $this->get(StorefrontUrl::route('website.home', ['locale' => 'en']))
        ->assertInertia(fn (Assert $page) => $page->where('storefront.currency.code', 'USD'));
});
