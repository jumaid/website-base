<?php

use App\Models\User;
use App\Support\StorefrontUrl;
use Inertia\Testing\AssertableInertia as Assert;

test('the storefront registration screen can be rendered', function () {
    $this->get(StorefrontUrl::route('website.account.register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('website/Account/Register'));
});

test('new customers can register on the storefront', function () {
    $response = $this->post(StorefrontUrl::route('website.account.register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(StorefrontUrl::route('website.account.index', ['locale' => 'en']));
    expect(User::query()->where('email', 'test@example.com')->value('is_backend_user'))->toBeFalsy();
});

test('there is no self-registration on the admin side', function () {
    $this->get('/management/register')->assertNotFound();
    $this->get('/register')->assertNotFound();
});
