<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

test('the first administrator comes from the configuration and is not overwritten on a second run', function (): void {
    config(['app.admin' => ['name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'first-password']]);
    $this->seed(DatabaseSeeder::class);

    config(['app.admin.password' => 'another-password']);
    $this->seed(DatabaseSeeder::class);

    $owner = User::query()->sole();

    expect($owner->email)->toBe('owner@example.com')
        ->and($owner->is_backend_user)->toBeTrue()
        ->and($owner->hasRole(RolesAndPermissionsSeeder::OWNER_ROLE))->toBeTrue()
        ->and($owner->can('settings.manage'))->toBeTrue()
        ->and(Hash::check('first-password', $owner->password))->toBeTrue();
});

test('no administrator is created without a configured email and password', function (): void {
    config(['app.admin' => ['name' => 'Owner', 'email' => null, 'password' => null]]);

    $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])->expectsOutputToContain('No administrator created')->assertSuccessful();

    expect(User::query()->count())->toBe(0);
});
