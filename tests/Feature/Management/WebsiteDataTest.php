<?php

use App\Models\Article;
use App\Models\Page;
use App\Models\User;
use App\Models\WebsiteData;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->withoutVite();
});

test('website data edit page is displayed for cms update users', function () {
    Permission::findOrCreate('cms.update', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('cms.update');

    $websitePage = Page::query()->create(['title' => 'SEO page', 'slug' => 'seo-page', 'status' => 'draft']);

    $this->actingAs($user)
        ->get(route('website-data.edit', ['entityType' => 'page', 'entityId' => $websitePage->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/WebsiteData/Edit')
            ->where('entity.type', 'page')
            ->where('entity.id', $websitePage->id)
            ->where('entity.title', 'SEO page')
            ->has('website_data.translations'),
        );
});

test('website data edit page is forbidden without cms update permission', function () {
    $user = User::factory()->create();

    $article = Article::query()->create(['title' => 'Private article']);

    $this->actingAs($user)
        ->get(route('website-data.edit', ['entityType' => 'article', 'entityId' => $article->id]))
        ->assertForbidden();
});

test('website data can be updated for articles and redirects back', function () {
    Permission::findOrCreate('cms.update', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('cms.update');

    $article = Article::query()->create(['title' => 'Reef guide']);
    $backUrl = route('cms.articles.show', $article, false);

    $this->actingAs($user)
        ->patch(route('website-data.update', ['entityType' => 'article', 'entityId' => $article->id]), [
            'canonical_url' => 'https://example.test/blog/reef-guide',
            'social_image_url' => 'https://example.test/images/reef-guide.jpg',
            'robots_noindex' => false,
            'robots_nofollow' => false,
            'is_published' => true,
            'published_at' => '2026-12-02T09:30',
            'back_url' => $backUrl,
            'translations' => [
                [
                    'locale' => 'en',
                    'page_title' => 'Article SEO Title',
                    'meta_title' => 'Article Meta Title',
                    'meta_description' => 'Article meta description.',
                    'og_title' => 'Article OG Title',
                    'og_description' => 'Article OG description.',
                    'excerpt' => 'Article website excerpt.',
                ],
                [
                    'locale' => 'dv',
                    'page_title' => 'ވެރިއަންޓް SEO',
                    'meta_title' => 'މެޓާ ޓައިޓަލް',
                    'meta_description' => 'މެޓާ ޑިސްކްރިޕްޝަން',
                    'og_title' => 'އޯޖީ ޓައިޓަލް',
                    'og_description' => 'އޯޖީ ޑިސްކްރިޕްޝަން',
                    'excerpt' => 'ވެބް އެކްސާޕްޓް',
                ],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect($backUrl);

    $websiteData = WebsiteData::query()
        ->where('websiteable_type', (new Article)->getMorphClass())
        ->where('websiteable_id', $article->id)
        ->firstOrFail();

    expect($websiteData->canonical_url)->toBe('https://example.test/blog/reef-guide');
    expect($websiteData->is_published)->toBeTrue();
    expect($websiteData->translations()->where('locale', 'en')->where('page_title', 'Article SEO Title')->exists())->toBeTrue();
    expect($websiteData->translations()->where('locale', 'dv')->where('page_title', 'ވެރިއަންޓް SEO')->exists())->toBeTrue();
});
