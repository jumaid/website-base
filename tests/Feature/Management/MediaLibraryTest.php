<?php

use App\Enums\ContentStatus;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('public');
});

/**
 * @param  array<int, string>  $permissions
 */
function mediaUser(array $permissions): User
{
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $user = User::factory()->create(['is_backend_user' => true]);
    $user->givePermissionTo($permissions);

    return $user;
}

function uploadLibraryImage(User $user, string $name = 'lagoon.jpg'): MediaAsset
{
    test()->actingAs($user)
        ->post(route('media.store'), ['images' => [UploadedFile::fake()->image($name)], 'alt' => 'Blue lagoon'])
        ->assertSessionHasNoErrors();

    return MediaAsset::query()->latest('id')->firstOrFail();
}

test('library uploads images, lists them and returns picker json', function (): void {
    $user = mediaUser(['cms.view', 'cms.update']);

    $asset = uploadLibraryImage($user);

    Storage::disk('public')->assertExists($asset->path);
    expect($asset->attachable_id)->toBeNull()
        ->and($asset->alt)->toBe('Blue lagoon');

    $this->actingAs($user)
        ->get(route('media.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Media/Index')
            ->has('assets.data', 1)
            ->where('permissions.can_delete', false));

    $this->actingAs($user)
        ->getJson(route('media.picker', ['search' => 'Blue']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $asset->id);
});

test('uploads must be images and need an editing permission', function (): void {
    $this->actingAs(mediaUser(['cms.view']))
        ->post(route('media.store'), ['images' => [UploadedFile::fake()->image('x.jpg')]])
        ->assertForbidden();

    $this->actingAs(mediaUser(['cms.view', 'cms.update']))
        ->post(route('media.store'), ['images' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]])
        ->assertSessionHasErrors('images.0');
});

test('a library image can be attached to a page and is then protected from deletion', function (): void {
    $user = mediaUser(['cms.view', 'cms.update', 'cms.delete']);
    $asset = uploadLibraryImage($user);
    $page = Page::query()->create(['slug' => 'about', 'title' => 'About', 'status' => ContentStatus::Draft]);

    $this->actingAs($user)
        ->post(route('cms.images.attach', ['contentType' => 'page', 'contentId' => $page->id]), ['media_id' => $asset->id])
        ->assertSessionHasNoErrors();

    expect($page->mediaAssets()->count())->toBe(1)
        ->and($page->mediaAssets()->value('path'))->toBe($asset->path);

    $this->actingAs($user)->delete(route('media.destroy', $asset));

    expect(MediaAsset::query()->whereKey($asset->id)->exists())->toBeTrue();
    Storage::disk('public')->assertExists($asset->path);
});

test('an unused library image is deleted with its file', function (): void {
    $user = mediaUser(['cms.view', 'cms.update', 'cms.delete']);
    $asset = uploadLibraryImage($user);

    $this->actingAs($user)->delete(route('media.destroy', $asset))->assertSessionHasNoErrors();

    expect(MediaAsset::query()->whereKey($asset->id)->exists())->toBeFalse();
    Storage::disk('public')->assertMissing($asset->path);
});
