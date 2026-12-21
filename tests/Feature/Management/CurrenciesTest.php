<?php

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->withoutVite();
});

test('currencies page is displayed for users with finance manage permission', function () {
    Permission::findOrCreate('settings.manage', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('settings.manage');

    $this->actingAs($user)
        ->get(route('currencies.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Currencies/Index')
            ->has('currencies')
            ->has('exchangeRates'),
        );
});

test('currencies page is forbidden for users without finance manage permission', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('currencies.index'))
        ->assertForbidden();
});

test('currency can be created and updated', function () {
    Permission::findOrCreate('settings.manage', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('settings.manage');

    $createResponse = $this->actingAs($user)
        ->post(route('currencies.store'), [
            'code' => 'EUR',
            'name' => 'Euro',
            'symbol' => '€',
            'decimal_places' => 2,
            'is_base' => false,
            'is_active' => true,
        ]);

    $createResponse->assertSessionHasNoErrors();

    $currency = Currency::query()->where('code', 'EUR')->firstOrFail();

    $createResponse->assertRedirect(route('currencies.show', $currency));

    $this->actingAs($user)
        ->patch(route('currencies.update', $currency), [
            'code' => 'EUR',
            'name' => 'Euro Currency',
            'symbol' => '€',
            'decimal_places' => 2,
            'is_base' => false,
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('currencies.index'));

    expect($currency->refresh()->name)->toBe('Euro Currency');
});

test('exchange rate can be created and updated', function () {
    Permission::findOrCreate('settings.manage', 'web');

    $user = User::factory()->create();
    $user->givePermissionTo('settings.manage');

    Currency::query()->create([
        'code' => 'EUR',
        'name' => 'Euro',
        'symbol' => '€',
        'decimal_places' => 2,
        'is_base' => false,
        'is_active' => true,
    ]);

    Currency::query()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'decimal_places' => 2,
        'is_base' => false,
        'is_active' => true,
    ]);

    $createResponse = $this->actingAs($user)
        ->post(route('exchange-rates.store'), [
            'from_currency' => 'EUR',
            'to_currency' => 'USD',
            'rate' => '1.0500',
            'rate_date' => '2026-11-30',
            'source' => 'ECB',
        ]);

    $createResponse->assertSessionHasNoErrors();

    $exchangeRate = ExchangeRate::query()->where('from_currency', 'EUR')->where('to_currency', 'USD')->firstOrFail();

    $createResponse->assertRedirect(route('exchange-rates.show', $exchangeRate));

    $this->actingAs($user)
        ->patch(route('exchange-rates.update', $exchangeRate), [
            'from_currency' => 'EUR',
            'to_currency' => 'USD',
            'rate' => '1.0600',
            'rate_date' => '2026-11-30',
            'source' => 'ECB revised',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('currencies.index'));

    expect($exchangeRate->refresh()->rate)->toBe('1.0600');
});
