<?php

use App\Enums\ArticleType;
use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\ContentCategory;
use App\Models\ContentTag;
use App\Models\Language;
use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();

    foreach ([['en', 'English', 'English', false, true], ['dv', 'Dhivehi', 'ދިވެހި', true, false]] as [$code, $name, $native, $rtl, $default]) {
        Language::query()->create([
            'code' => $code,
            'name' => $name,
            'native_name' => $native,
            'is_rtl' => $rtl,
            'is_active' => true,
            'is_default' => $default,
        ]);
    }

    foreach (['cms.view', 'cms.create', 'cms.update', 'cms.delete', 'cms.approve'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $this->editor = User::factory()->create(['is_backend_user' => true]);
    $this->editor->givePermissionTo(['cms.view', 'cms.create', 'cms.update', 'cms.delete', 'cms.approve']);
});

test('articles index requires cms view permission and supports filters', function (): void {
    $category = ContentCategory::query()->create(['name' => 'Tutorials']);
    Article::query()->create(['title' => 'Packing 101', 'article_type' => ArticleType::Tutorial, 'content_category_id' => $category->id]);
    Article::query()->create(['title' => 'Our story', 'article_type' => ArticleType::Story]);

    $this->actingAs(User::factory()->create(['is_backend_user' => true]))
        ->get(route('cms.articles.index'))
        ->assertForbidden();

    $this->actingAs($this->editor)
        ->get(route('cms.articles.index', ['category' => $category->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Cms/Articles/Index')
            ->has('articles.data', 1)
            ->where('articles.data.0.title', 'Packing 101')
            ->has('type_options', count(ArticleType::cases()))
            ->where('auto_translate_enabled', false));
});

test('article can be created with category tags and translations then shown', function (): void {
    $category = ContentCategory::query()->create(['name' => 'Tutorials']);
    $tags = collect(['Diving', 'Planning'])->map(fn (string $name) => ContentTag::query()->create(['name' => $name]));

    $response = $this->actingAs($this->editor)->post(route('cms.articles.store'), [
        'slug' => '',
        'article_type' => 'tutorial',
        'content_category_id' => $category->id,
        'tag_ids' => $tags->pluck('id')->all(),
        'video_url' => '',
        'is_featured' => true,
        'status' => 'draft',
        'published_at' => '',
        'translations' => [
            ['locale' => 'en', 'title' => 'Pack for a boat trip', 'summary' => 'Step by step', 'body' => 'Steps'],
            ['locale' => 'dv', 'title' => 'ބްރޭސްލެޓް', 'summary' => '', 'body' => ''],
        ],
    ]);

    $article = Article::query()->sole();

    $response->assertSessionHasNoErrors()->assertRedirect(route('cms.articles.show', $article));

    expect($article->slug)->toBe('pack-for-a-boat-trip')
        ->and($article->title)->toBe('Pack for a boat trip')
        ->and($article->article_type)->toBe(ArticleType::Tutorial)
        ->and($article->is_featured)->toBeTrue()
        ->and($article->tags()->count())->toBe(2)
        ->and($article->translations()->pluck('locale')->sort()->values()->all())->toBe(['dv', 'en']);

    $this->actingAs($this->editor)
        ->get(route('cms.articles.show', $article))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Cms/Articles/Show')
            ->where('article.category.name', 'Tutorials')
            ->has('article.tags', 2)
            ->where('article.allowed_statuses', ['draft', 'review', 'scheduled', 'published']));
});

test('video articles need an https video url', function (): void {
    $this->actingAs($this->editor)
        ->post(route('cms.articles.store'), [
            'article_type' => 'video',
            'is_featured' => false,
            'status' => 'draft',
            'translations' => [['locale' => 'en', 'title' => 'Loom weaving video']],
        ])
        ->assertSessionHasErrors('video_url');
});

test('first uploaded article image becomes the featured image and deleting it promotes the next', function (): void {
    Storage::fake('public');
    $article = Article::query()->create(['title' => 'Gallery']);

    foreach (['a.jpg', 'b.jpg'] as $file) {
        $this->actingAs($this->editor)
            ->post(route('cms.images.store', ['contentType' => 'article', 'contentId' => $article->id]), [
                'image' => UploadedFile::fake()->image($file),
            ])
            ->assertSessionHasNoErrors();
    }

    [$first, $second] = $article->mediaAssets()->orderBy('sort_order')->get()->all();

    Storage::disk('public')->assertExists($first->path);
    expect($first->is_primary)->toBeTrue()->and($second->is_primary)->toBeFalse();

    $this->actingAs($this->editor)->delete(route('cms.images.destroy', $first))->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($first->path);
    expect($second->refresh()->is_primary)->toBeTrue()
        ->and(MediaAsset::query()->whereKey($first->id)->exists())->toBeFalse();
});

test('article website data can be edited through the shared website data editor', function (): void {
    $article = Article::query()->create(['title' => 'SEO article', 'status' => ContentStatus::Draft]);

    $this->actingAs($this->editor)
        ->get(route('website-data.edit', ['entityType' => 'article', 'entityId' => $article->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('management/WebsiteData/Edit'));
});

test('article can be deleted', function (): void {
    $article = Article::query()->create(['title' => 'Old news']);

    $this->actingAs($this->editor)
        ->delete(route('cms.articles.destroy', $article))
        ->assertRedirect(route('cms.articles.index'));

    expect(Article::query()->whereKey($article->id)->exists())->toBeFalse();
});
