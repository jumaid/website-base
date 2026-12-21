<?php

use App\Models\TaxCode;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->withoutVite();
});

test('tax settings page is displayed for users with finance manage permission', function () {
    Permission::findOrCreate('settings.manage', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('settings.manage');

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('taxes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Taxes/Index')
            ->has('taxCodes'),
        );
});

test('tax settings page is forbidden for users without finance manage permission', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('taxes.index'))
        ->assertForbidden();
});

test('tax code can be created from settings', function () {
    Permission::findOrCreate('settings.manage', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('settings.manage');

    $createResponse = $this->actingAs($user)
        ->post(route('taxes.store'), [
            'code' => 'GST-GEN',
            'name' => 'General GST 9%',
            'sector' => 'general',
            'rate' => '9.0000',
            'effective_from' => '2028-01-01',
            'effective_to' => null,
            'is_inclusive' => false,
            'is_active' => true,
            'reference' => 'Test update',
        ]);

    $createResponse->assertSessionHasNoErrors();

    $createdTaxCode = TaxCode::query()
        ->where('code', 'GST-GEN')
        ->whereDate('effective_from', '2028-01-01')
        ->firstOrFail();

    $createResponse->assertRedirect(route('taxes.show', $createdTaxCode));

    expect(TaxCode::query()->where('code', 'GST-GEN')->whereDate('effective_from', '2028-01-01')->exists())->toBeTrue();
});

test('tax code effective date ranges cannot overlap for same code and sector', function () {
    Permission::findOrCreate('settings.manage', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('settings.manage');

    TaxCode::query()->create([
        'code' => 'GST-GEN',
        'name' => 'General GST 8%',
        'sector' => 'general',
        'rate' => '8.0000',
        'effective_from' => '2023-01-01',
        'effective_to' => null,
        'is_inclusive' => false,
        'is_active' => true,
        'reference' => 'Current',
    ]);

    $this->actingAs($user)
        ->from(route('taxes.index'))
        ->post(route('taxes.store'), [
            'code' => 'GST-GEN',
            'name' => 'General GST 9%',
            'sector' => 'general',
            'rate' => '9.0000',
            'effective_from' => '2024-01-01',
            'effective_to' => null,
            'is_inclusive' => false,
            'is_active' => true,
            'reference' => 'Overlap attempt',
        ])
        ->assertSessionHasErrors(['effective_from'])
        ->assertRedirect(route('taxes.index'));
});

test('tax code row can be updated', function () {
    Permission::findOrCreate('settings.manage', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('settings.manage');

    $taxCode = TaxCode::query()->create([
        'code' => 'GST-TRS',
        'name' => 'Tourism GST 17%',
        'sector' => 'tourism',
        'rate' => '17.0000',
        'effective_from' => '2025-07-01',
        'effective_to' => null,
        'is_inclusive' => false,
        'is_active' => true,
        'reference' => 'Current',
    ]);

    $this->actingAs($user)
        ->patch(route('taxes.update', $taxCode), [
            'code' => 'GST-TRS',
            'name' => 'Tourism GST 17% Updated',
            'sector' => 'tourism',
            'rate' => '17.0000',
            'effective_from' => '2025-07-01',
            'effective_to' => null,
            'is_inclusive' => false,
            'is_active' => true,
            'reference' => 'Updated',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('taxes.index'));

    expect($taxCode->refresh()->name)->toBe('Tourism GST 17% Updated');
});
