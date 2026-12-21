<?php

use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\Language;
use App\Models\Page;
use App\Models\User;
use App\Support\StorefrontUrl;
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
});

/**
 * @param  list<string>  $permissions
 */
function workflowUser(array $permissions): User
{
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $user = User::factory()->create(['is_backend_user' => true]);
    $user->givePermissionTo($permissions);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function pagePayload(string $status, ?string $publishedAt = null): array
{
    return [
        'slug' => '',
        'title' => 'Shipping & Returns',
        'summary' => 'How delivery works',
        'body' => 'Body',
        'status' => $status,
        'published_at' => $publishedAt,
        'translations' => [
            ['locale' => 'en', 'title' => 'Shipping & Returns', 'summary' => 'How delivery works', 'body' => 'Body'],
        ],
    ];
}

test('editor without approval rights can submit a page for review but not publish it', function (): void {
    $editor = workflowUser(['cms.create']);

    $this->actingAs($editor)
        ->post(route('cms.pages.store'), pagePayload('published'))
        ->assertSessionHasErrors('status');

    $this->actingAs($editor)
        ->post(route('cms.pages.store'), pagePayload('review'))
        ->assertSessionHasNoErrors();

    expect(Page::query()->whereNull('system_key')->sole()->status)->toBe(ContentStatus::Review);
});

test('approver publishing without a date publishes immediately', function (): void {
    $approver = workflowUser(['cms.create', 'cms.approve']);

    $this->actingAs($approver)
        ->post(route('cms.pages.store'), pagePayload('published'))
        ->assertSessionHasNoErrors();

    $page = Page::query()->whereNull('system_key')->sole();

    expect($page->status)->toBe(ContentStatus::Published)
        ->and($page->published_at)->not->toBeNull()
        ->and(Page::query()->whereNull('system_key')->publiclyVisible()->count())->toBe(1);
});

test('scheduled content needs a future publish time', function (): void {
    $approver = workflowUser(['cms.create', 'cms.approve']);

    $this->actingAs($approver)
        ->post(route('cms.pages.store'), pagePayload('scheduled'))
        ->assertSessionHasErrors('published_at');

    $this->actingAs($approver)
        ->post(route('cms.pages.store'), pagePayload('scheduled', now()->subHour()->format('Y-m-d\TH:i')))
        ->assertSessionHasErrors('published_at');

    $this->actingAs($approver)
        ->post(route('cms.pages.store'), pagePayload('scheduled', now()->addDay()->format('Y-m-d\TH:i')))
        ->assertSessionHasNoErrors();

    expect(Page::query()->whereNull('system_key')->sole()->status)->toBe(ContentStatus::Scheduled)
        ->and(Page::query()->whereNull('system_key')->publiclyVisible()->count())->toBe(0);
});

test('published content can only move back to draft', function (): void {
    $approver = workflowUser(['cms.update', 'cms.approve']);
    $page = Page::query()->create([
        'slug' => 'about',
        'title' => 'About',
        'status' => ContentStatus::Published,
        'published_at' => now()->subDay(),
    ]);

    $this->actingAs($approver)
        ->patch(route('cms.pages.update', $page), [...pagePayload('review'), 'slug' => 'about'])
        ->assertSessionHasErrors('status');

    $this->actingAs($approver)
        ->patch(route('cms.pages.update', $page), [...pagePayload('draft'), 'slug' => 'about'])
        ->assertSessionHasNoErrors();

    expect($page->refresh()->status)->toBe(ContentStatus::Draft);
});

test('publish command publishes due scheduled pages and articles only', function (): void {
    $duePage = Page::query()->create([
        'slug' => 'due-page',
        'title' => 'Due page',
        'status' => ContentStatus::Scheduled,
        'published_at' => now()->subMinute(),
    ]);
    $futurePage = Page::query()->create([
        'slug' => 'future-page',
        'title' => 'Future page',
        'status' => ContentStatus::Scheduled,
        'published_at' => now()->addDay(),
    ]);
    $dueArticle = Article::query()->create([
        'slug' => 'due-article',
        'title' => 'Due article',
        'status' => ContentStatus::Scheduled,
        'published_at' => now()->subMinute(),
    ]);

    $this->artisan('cms:publish-scheduled')
        ->expectsOutputToContain('Published 2 scheduled item(s) and 0 scheduled layout(s).')
        ->assertSuccessful();

    expect($duePage->refresh()->status)->toBe(ContentStatus::Published)
        ->and($dueArticle->refresh()->status)->toBe(ContentStatus::Published)
        ->and($futurePage->refresh()->status)->toBe(ContentStatus::Scheduled);
});

test('storefront hides pages that are not yet live', function (): void {
    Page::query()->create([
        'slug' => 'draft-page',
        'title' => 'Draft page',
        'status' => ContentStatus::Draft,
    ]);
    Page::query()->create([
        'slug' => 'scheduled-page',
        'title' => 'Scheduled page',
        'status' => ContentStatus::Scheduled,
        'published_at' => now()->addDay(),
    ]);

    $this->get(StorefrontUrl::route('website.pages.show', ['locale' => 'en', 'slug' => 'draft-page']))->assertNotFound();
    $this->get(StorefrontUrl::route('website.pages.show', ['locale' => 'en', 'slug' => 'scheduled-page']))->assertNotFound();
});
