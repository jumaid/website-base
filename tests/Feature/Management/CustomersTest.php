<?php

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerConsent;
use App\Models\CustomerNote;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->withoutVite();
});

test('customers page is displayed for users with customers view permission', function () {
    Permission::findOrCreate('customers.view', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('customers.view');

    Customer::query()->create([
        'type' => 'individual',
        'name' => 'Aisha Adam',
        'email' => 'aisha@example.test',
        'phone' => '+9607001000',
        'country' => 'MV',
    ]);

    $this->actingAs($user)
        ->get(route('customers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Customers/Index')
            ->has('customers.data', 1)
            ->where('customers.data.0.name', 'Aisha Adam'));
});

test('customers page is forbidden for users without customers view permission', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('customers.index'))
        ->assertForbidden();
});

test('customer details page includes related crm records', function () {
    Permission::findOrCreate('customers.view', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('customers.view');

    $customer = Customer::query()->create([
        'type' => 'business',
        'name' => 'Lagoon Crafts',
        'email' => 'team@lagoon.example.test',
        'phone' => '+9607002000',
        'country' => 'MV',
    ]);

    CustomerAddress::query()->create([
        'customer_id' => $customer->id,
        'label' => 'Main',
        'address_line_1' => 'Majeedhee Magu',
        'city' => 'Male',
        'country' => 'MV',
        'is_default_shipping' => true,
    ]);

    CustomerConsent::query()->create([
        'customer_id' => $customer->id,
        'consent_type' => 'marketing_email',
        'consent_given' => true,
        'consented_at' => now(),
        'source' => 'in-store',
    ]);

    CustomerNote::query()->create([
        'customer_id' => $customer->id,
        'author_id' => $user->id,
        'note' => 'Prefers WhatsApp updates.',
        'noted_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('customers.show', $customer))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Customers/Show')
            ->where('customer.name', 'Lagoon Crafts')
            ->has('customer.addresses', 1)
            ->has('customer.consents', 1)
            ->has('customer.customer_notes', 1));
});

test('customer can be created with customers create permission', function () {
    Permission::findOrCreate('customers.create', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('customers.create');

    $this->actingAs($user)
        ->post(route('customers.store'), [
            'type' => 'individual',
            'name' => 'Created Customer',
            'email' => 'created@example.test',
            'phone' => '+9607003000',
            'country' => 'MV',
            'notes' => 'Created from test',
            'consent_at' => now()->toIso8601String(),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $customer = Customer::query()->where('email', 'created@example.test')->first();

    expect($customer)->not->toBeNull();
    expect($customer?->name)->toBe('Created Customer');
});

test('duplicate customer details are rejected', function () {
    Permission::findOrCreate('customers.create', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('customers.create');

    Customer::query()->create([
        'type' => 'individual',
        'name' => 'Duplicate Name',
        'email' => 'duplicate@example.test',
        'phone' => '+9607004000',
    ]);

    $this->actingAs($user)
        ->post(route('customers.store'), [
            'type' => 'individual',
            'name' => 'Duplicate Name',
            'email' => 'duplicate@example.test',
            'phone' => '+9607004000',
        ])
        ->assertSessionHasErrors(['email', 'phone', 'name']);
});

test('customer can be updated with customers update permission', function () {
    Permission::findOrCreate('customers.update', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('customers.update');

    $customer = Customer::query()->create([
        'type' => 'individual',
        'name' => 'Original Customer',
        'email' => 'original@example.test',
    ]);

    $this->actingAs($user)
        ->patch(route('customers.update', $customer), [
            'type' => 'business',
            'name' => 'Updated Customer',
            'email' => 'updated@example.test',
            'phone' => '+9607005000',
            'country' => 'MV',
            'notes' => 'Updated in test',
            'consent_at' => now()->toIso8601String(),
        ])
        ->assertSessionHasNoErrors();

    expect($customer->refresh()->name)->toBe('Updated Customer');
    expect($customer->type)->toBe('business');
});

test('customer address can be added with customers update permission', function () {
    Permission::findOrCreate('customers.update', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('customers.update');

    $customer = Customer::query()->create([
        'type' => 'individual',
        'name' => 'Address Customer',
        'email' => 'address@example.test',
    ]);

    $this->actingAs($user)
        ->post(route('customers.addresses.store', $customer), [
            'label' => 'Home',
            'recipient_name' => 'Address Customer',
            'phone' => '+9607999000',
            'country' => 'MV',
            'city' => 'Male',
            'address_line_1' => 'Majeedhee Magu',
            'postal_code' => '20050',
            'is_default_billing' => true,
            'is_default_shipping' => true,
        ])
        ->assertSessionHasNoErrors();

    expect(CustomerAddress::query()->where('customer_id', $customer->id)->count())->toBe(1);
});

test('customer can be deleted with customers delete permission', function () {
    Permission::findOrCreate('customers.delete', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('customers.delete');

    $customer = Customer::query()->create([
        'type' => 'individual',
        'name' => 'Delete Customer',
        'email' => 'delete@example.test',
    ]);

    $this->actingAs($user)
        ->delete(route('customers.destroy', $customer))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('customers.index'));

    expect(Customer::query()->whereKey($customer->id)->exists())->toBeFalse();
});
