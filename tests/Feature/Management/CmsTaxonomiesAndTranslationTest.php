<?php

use App\Models\Article;
use App\Models\BusinessSetting;
use App\Models\ContentCategory;
use App\Models\ContentTag;
use App\Models\Language;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();

    foreach ([['en', 'English', true], ['dv', 'Dhivehi', false]] as [$code, $name, $default]) {
        Language::query()->create([
            'code' => $code,
            'name' => $name,
            'native_name' => $name,
            'is_rtl' => $code === 'dv',
            'is_active' => true,
            'is_default' => $default,
        ]);
    }

    foreach (['cms.view', 'cms.create', 'cms.update', 'cms.delete'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $this->editor = User::factory()->create(['is_backend_user' => true]);
    $this->editor->givePermissionTo(['cms.view', 'cms.create', 'cms.update', 'cms.delete']);
});

test('content category can be created with translations and listed with article counts', function (): void {
    $this->actingAs($this->editor)
        ->post(route('cms.taxonomies.store', 'categories'), [
            'slug' => '',
            'translations' => [
                ['locale' => 'en', 'name' => 'Maker stories', 'description' => 'Meet our makers'],
                ['locale' => 'dv', 'name' => 'ހަދާ މީހުން', 'description' => ''],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cms.taxonomies.index', 'categories'));

    $category = ContentCategory::query()->sole();
    Article::query()->create(['title' => 'Aisha', 'content_category_id' => $category->id]);

    expect($category->slug)->toBe('maker-stories')
        ->and($category->description)->toBe('Meet our makers')
        ->and($category->translations()->count())->toBe(2);

    $this->actingAs($this->editor)
        ->get(route('cms.taxonomies.index', 'categories'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Cms/Taxonomies/Index')
            ->where('taxonomy', 'categories')
            ->where('records.data.0.articles_count', 1));
});

test('deleting a category or tag detaches it from articles', function (): void {
    $category = ContentCategory::query()->create(['name' => 'News']);
    $tag = ContentTag::query()->create(['name' => 'Shells']);
    $article = Article::query()->create(['title' => 'Shell season', 'content_category_id' => $category->id]);
    $article->tags()->attach($tag);

    $this->actingAs($this->editor)->delete(route('cms.taxonomies.destroy', ['categories', $category->id]))->assertSessionHasNoErrors();
    $this->actingAs($this->editor)->delete(route('cms.taxonomies.destroy', ['tags', $tag->id]))->assertSessionHasNoErrors();

    expect($article->refresh()->content_category_id)->toBeNull()
        ->and($article->tags()->count())->toBe(0);
});

test('unknown taxonomy returns not found', function (): void {
    $this->actingAs($this->editor)->get('/management/cms/taxonomies/colours')->assertNotFound();
});

test('auto translate returns google translations when enabled', function (): void {
    BusinessSetting::query()->create([
        'name' => 'Island Stays',
        'country_code' => 'MV',
        'google_translate_enabled' => true,
        'google_translate_api_key' => 'test-key',
    ]);

    Http::fake([
        'translation.googleapis.com/*' => Http::response([
            'data' => ['translations' => [
                ['translatedText' => 'ބޮޑު &amp; ރީތި'],
                ['translatedText' => 'ސަމަރީ'],
            ]],
        ]),
    ]);

    $this->actingAs($this->editor)
        ->postJson(route('cms.translate'), [
            'source_locale' => 'en',
            'target_locale' => 'dv',
            'fields' => ['title' => 'Big & beautiful', 'summary' => 'Summary', 'body' => ''],
        ])
        ->assertOk()
        ->assertJson(['fields' => ['title' => 'ބޮޑު & ރީތި', 'summary' => 'ސަމަރީ', 'body' => '']]);

    Http::assertSent(fn ($request) => $request['target'] === 'dv'
        && $request['q'] === ['Big & beautiful', 'Summary']
        && str_contains($request->url(), 'key=test-key'));
});

test('auto translate explains when it is disabled', function (): void {
    Http::fake();

    $this->actingAs($this->editor)
        ->postJson(route('cms.translate'), [
            'source_locale' => 'en',
            'target_locale' => 'dv',
            'fields' => ['title' => 'Hello'],
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Auto-translate is disabled. Enable Google Translate in business settings.');

    Http::assertNothingSent();
});

test('business settings keep the saved translate api key when left blank', function (): void {
    Permission::findOrCreate('settings.manage', 'web');
    $admin = User::factory()->create(['is_backend_user' => true]);
    $admin->givePermissionTo('settings.manage');

    $payload = [
        'name' => 'Island Stays',
        'country_code' => 'MV',
        'invoice_prefix' => 'INV',
        'timezone' => 'Indian/Maldives',
        'date_format' => 'Y-m-d',
        'number_format' => '1,234.56',
        'default_currency_code' => 'MVR',
        'retain_data_indefinitely' => true,
        'google_translate_enabled' => true,
    ];

    $this->actingAs($admin)->patch(route('business-settings.update'), [...$payload, 'google_translate_api_key' => 'secret-key'])->assertSessionHasNoErrors();
    $this->actingAs($admin)->patch(route('business-settings.update'), [...$payload, 'google_translate_api_key' => ''])->assertSessionHasNoErrors();

    $settings = BusinessSetting::query()->sole();
    expect($settings->google_translate_api_key)->toBe('secret-key')
        ->and($settings->getRawOriginal('google_translate_api_key'))->not->toBe('secret-key');

    $this->actingAs($admin)
        ->get(route('business-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('businessSettings.has_google_translate_api_key', true)
            ->missing('businessSettings.google_translate_api_key'));
});
