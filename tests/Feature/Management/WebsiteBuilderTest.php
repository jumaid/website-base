<?php

use App\Enums\ContentStatus;
use App\Models\ContentVersion;
use App\Models\Language;
use App\Models\Page;
use App\Models\StorefrontTemplate;
use App\Models\User;
use App\Support\StorefrontUrl;
use Illuminate\Support\Arr;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();

    Language::query()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_rtl' => false, 'is_active' => true, 'is_default' => true]);
    Language::query()->create(['code' => 'dv', 'name' => 'Dhivehi', 'native_name' => 'ދިވެހި', 'is_rtl' => true, 'is_active' => true, 'is_default' => false]);
});

/**
 * @param  array<int, string>  $permissions
 */
function builderUser(array $permissions): User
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
function richTextLayout(string $heading, string $content = '<p>Body</p>'): array
{
    return [
        'schema_version' => 1,
        'sections' => [[
            'id' => 'intro01',
            'type' => 'rich_text',
            'settings' => ['width' => 'normal', 'alignment' => 'start'],
            'translations' => ['en' => ['heading' => $heading, 'content' => $content]],
            'visibility' => ['hidden' => false, 'desktop' => true, 'mobile' => true],
        ]],
    ];
}

/**
 * @return array{targetType: string, target: int}
 */
function homepageTarget(): array
{
    return ['targetType' => 'page', 'target' => Page::homepage()->id];
}

test('builder editor opens for the homepage with block definitions and permissions', function (): void {
    $this->actingAs(builderUser(['cms.view']))
        ->get(route('website-builder.homepage'))
        ->assertRedirect(route('website-builder.edit', homepageTarget()));

    $this->actingAs(builderUser(['cms.view']))
        ->get(route('website-builder.edit', homepageTarget()))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/WebsiteBuilder/Editor')
            ->where('target.is_homepage', true)
            ->where('layout.sections.0.type', 'hero')
            ->has('block_templates.rich_text')
            ->where('permissions.can_update', false));
});

test('saving a draft needs cms update and keeps the live page unchanged until published', function (): void {
    $this->actingAs(builderUser(['cms.view']))
        ->put(route('website-builder.draft.save', homepageTarget()), ['layout' => richTextLayout('Draft heading')])
        ->assertForbidden();

    $editor = builderUser(['cms.view', 'cms.update']);

    $this->actingAs($editor)
        ->put(route('website-builder.draft.save', homepageTarget()), ['layout' => richTextLayout('Draft heading')])
        ->assertSessionHasNoErrors();

    expect(Page::homepage()->draft_layout['sections'][0]['translations']['en']['heading'])->toBe('Draft heading');

    $this->get(StorefrontUrl::route('website.home', ['locale' => 'en']))
        ->assertInertia(fn (Assert $page) => $page->where('sections.0.type', 'hero'));

    $this->actingAs($editor)
        ->post(route('website-builder.publish', homepageTarget()))
        ->assertForbidden();
});

test('publishing makes the layout live, records a version and localises with fallback', function (): void {
    $approver = builderUser(['cms.view', 'cms.update', 'cms.approve']);

    $this->actingAs($approver)
        ->post(route('website-builder.publish', homepageTarget()), ['layout' => richTextLayout('Welcome'), 'notes' => 'Launch'])
        ->assertSessionHasNoErrors();

    $homepage = Page::homepage();

    expect($homepage->published_layout)->toBe($homepage->draft_layout)
        ->and($homepage->layout_published_at)->not->toBeNull()
        ->and(ContentVersion::query()->where('status', 'layout')->count())->toBe(1);

    $this->get(StorefrontUrl::route('website.home', ['locale' => 'dv']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sections.0.type', 'rich_text')
            ->where('sections.0.settings.heading', 'Welcome'));
});

test('layout validation rejects unknown blocks and invalid options and sanitises rich text', function (): void {
    $editor = builderUser(['cms.view', 'cms.update']);

    $this->actingAs($editor)
        ->put(route('website-builder.draft.save', homepageTarget()), ['layout' => ['schema_version' => 1, 'sections' => [['type' => 'marquee']]]])
        ->assertSessionHasErrors('layout.sections.0.type');

    $invalidOption = richTextLayout('Hi');
    $invalidOption['sections'][0]['settings']['width'] = 'enormous';

    $this->actingAs($editor)
        ->put(route('website-builder.draft.save', homepageTarget()), ['layout' => $invalidOption])
        ->assertSessionHasErrors('layout.sections.0.settings.width');

    $this->actingAs($editor)
        ->put(route('website-builder.draft.save', homepageTarget()), ['layout' => richTextLayout('Hi', '<p onclick="x()">Safe<script>alert(1)</script></p>')])
        ->assertSessionHasNoErrors();

    expect(Page::homepage()->draft_layout['sections'][0]['translations']['en']['content'])->toBe('<p>Safe</p>');
});

test('template layouts keep required slots visible and restore missing slots', function (): void {
    $editor = builderUser(['cms.view', 'cms.update']);

    $this->actingAs($editor)
        ->put(route('website-builder.draft.save', ['targetType' => 'template', 'target' => 'article']), [
            'layout' => [
                'schema_version' => 1,
                'settings' => [],
                'slots' => [
                    ['key' => 'body', 'position' => 'main', 'visible' => false],
                    ['key' => 'tags', 'position' => 'main', 'visible' => false],
                ],
                'sections_above' => [],
                'sections_below' => [],
            ],
        ])
        ->assertSessionHasNoErrors();

    $slots = collect(StorefrontTemplate::forKey('article')->draft_layout['slots'])->keyBy('key');

    expect($slots->has('related_articles'))->toBeTrue()
        ->and($slots['body']['visible'])->toBeTrue()
        ->and($slots['tags']['visible'])->toBeFalse();

    $this->actingAs($editor)
        ->get(route('website-builder.edit', ['targetType' => 'template', 'target' => 'missing']))
        ->assertNotFound();
});

test('scheduled layouts are published by the scheduler command', function (): void {
    $approver = builderUser(['cms.view', 'cms.update', 'cms.approve']);

    $this->actingAs($approver)
        ->post(route('website-builder.schedule', homepageTarget()), ['layout' => richTextLayout('Later'), 'publish_at' => now()->subMinute()->toDateTimeString()])
        ->assertSessionHasErrors('publish_at');

    $this->actingAs($approver)
        ->post(route('website-builder.schedule', homepageTarget()), ['layout' => richTextLayout('Later'), 'publish_at' => now()->addHour()->toDateTimeString()])
        ->assertSessionHasNoErrors();

    expect(Page::homepage()->published_layout)->toBeNull();

    $this->travel(2)->hours();

    $this->artisan('cms:publish-scheduled')->assertSuccessful();

    $homepage = Page::homepage();

    expect($homepage->published_layout['sections'][0]['translations']['en']['heading'])->toBe('Later')
        ->and($homepage->layout_publish_at)->toBeNull();
});

test('restoring a version loads it into the draft without changing the live layout', function (): void {
    $approver = builderUser(['cms.view', 'cms.update', 'cms.approve']);

    $this->actingAs($approver)->post(route('website-builder.publish', homepageTarget()), ['layout' => richTextLayout('First')]);
    $this->actingAs($approver)->post(route('website-builder.publish', homepageTarget()), ['layout' => richTextLayout('Second')]);

    $first = ContentVersion::query()->where('status', 'layout')->orderBy('version_number')->firstOrFail();

    $this->actingAs($approver)
        ->post(route('website-builder.versions.restore', [...homepageTarget(), 'version' => $first->id]))
        ->assertSessionHasNoErrors();

    $homepage = Page::homepage();

    expect($homepage->draft_layout['sections'][0]['translations']['en']['heading'])->toBe('First')
        ->and($homepage->published_layout['sections'][0]['translations']['en']['heading'])->toBe('Second');

    $other = Page::query()->create(['slug' => 'about', 'title' => 'About', 'status' => ContentStatus::Published, 'published_at' => now()]);

    $this->actingAs($approver)
        ->post(route('website-builder.versions.restore', ['targetType' => 'page', 'target' => $other->id, 'version' => $first->id]))
        ->assertNotFound();
});

test('preview renders the draft for cms viewers only and is never indexed', function (): void {
    $editor = builderUser(['cms.view', 'cms.update']);
    $this->actingAs($editor)->put(route('website-builder.draft.save', homepageTarget()), ['layout' => richTextLayout('Preview me')]);

    $this->actingAs(User::factory()->create(['is_backend_user' => true]))
        ->get(route('website-builder.preview', homepageTarget()))
        ->assertForbidden();

    $this->actingAs($editor)
        ->get(route('website-builder.preview', [...homepageTarget(), 'locale' => 'dv']))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Home')
            ->where('sections.0.settings.heading', 'Preview me')
            ->where('storefront.locale.is_rtl', true)
            ->where('storefront.preview.target_type', 'page'));
});

test('resolve endpoint returns rendered sections for an unsaved layout', function (): void {
    $this->actingAs(builderUser(['cms.view']))
        ->postJson(route('website-builder.resolve', homepageTarget()), ['layout' => richTextLayout('Live edit'), 'locale' => 'en'])
        ->assertOk()
        ->assertJsonPath('sections.0.settings.heading', 'Live edit');

    $this->actingAs(builderUser(['cms.view']))
        ->postJson(route('website-builder.resolve', homepageTarget()), ['layout' => ['schema_version' => 1, 'sections' => [['type' => 'marquee']]]])
        ->assertUnprocessable();
});

test('the homepage cannot be deleted or unpublished', function (): void {
    $user = builderUser(['cms.view', 'cms.update', 'cms.delete', 'cms.approve']);
    $homepage = Page::homepage();

    $this->actingAs($user)->delete(route('cms.pages.destroy', $homepage));

    expect(Page::homepage())->not->toBeNull();

    $this->actingAs($user)
        ->patch(route('cms.pages.update', $homepage), [
            'slug' => 'home',
            'title' => 'Home',
            'status' => 'draft',
            'translations' => [['locale' => 'en', 'title' => 'Home']],
        ])
        ->assertSessionHasErrors('status');

    expect(Arr::get(Page::homepage()->toArray(), 'status'))->toBe('published');
});
