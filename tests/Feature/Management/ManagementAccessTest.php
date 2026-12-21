<?php

use App\Models\AuditLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createBackendUserWithPermissions(array $permissions): User
{
    foreach ($permissions as $permissionName) {
        Permission::findOrCreate($permissionName, 'web');
    }

    $role = Role::findOrCreate('Test Management Role', 'web');
    $role->syncPermissions($permissions);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('users index requires identity view permission', function () {
    $allowedUser = createBackendUserWithPermissions(['identity.view']);

    $this->actingAs($allowedUser)
        ->get(route('management.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('management/Users/Index'));

    $blockedUser = User::factory()->create();

    $this->actingAs($blockedUser)
        ->get(route('management.users.index'))
        ->assertForbidden();
});

test('roles page requires roles manage permission', function () {
    $allowedUser = createBackendUserWithPermissions(['roles.manage']);

    $this->actingAs($allowedUser)
        ->get(route('management.roles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('management/Roles/Index'));
});

test('audit logs page requires audit view permission', function () {
    $allowedUser = createBackendUserWithPermissions(['audit.view']);

    AuditLog::query()->create([
        'actor_id' => $allowedUser->id,
        'action' => 'updated',
        'entity_type' => User::class,
        'entity_id' => $allowedUser->id,
        'before' => ['name' => 'Before'],
        'after' => ['name' => 'After'],
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
    ]);

    $this->actingAs($allowedUser)
        ->get(route('management.audit-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('management/AuditLogs/Index'));
});

test('users can be created through management user module', function () {
    $admin = createBackendUserWithPermissions(['identity.create']);
    Role::findOrCreate('Customer Service', 'web');

    $createResponse = $this->actingAs($admin)
        ->post(route('management.users.store'), [
            'name' => 'Managed User',
            'email' => 'managed@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_backend_user' => true,
            'is_active' => true,
            'roles' => ['Customer Service'],
        ]);

    $createdUser = User::query()->where('email', 'managed@example.com')->firstOrFail();

    $createResponse->assertRedirect(route('management.users.show', $createdUser));

    expect($createdUser->is_backend_user)->toBeTrue();
    expect($createdUser->hasRole('Customer Service'))->toBeTrue();
});
