<?php

use App\Models\User;
use App\Support\StorefrontUrl;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Spatie\Permission\Models\Role;

test('login screen can be rendered', function () {
    expect(route('login', absolute: false))->toBe('/management/login');

    $response = $this->get(route('login'));

    $response->assertOk();
});

test('the management root sends guests to the admin login and staff to the dashboard', function () {
    $this->get('/management')->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get('/management')
        ->assertRedirect(route('dashboard'));
});

test('guests opening an admin page are sent to the admin login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('customers can not sign in on the admin login', function () {
    $user = User::factory()->publicUser()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('signed-in customers opening the admin login are sent to their storefront account', function () {
    $this->actingAs(User::factory()->publicUser()->create())
        ->get(route('login'))
        ->assertRedirect(StorefrontUrl::route('website.account.index'));
});

test('customers can sign in on the storefront login', function () {
    $user = User::factory()->publicUser()->create();

    $this->get(StorefrontUrl::route('website.account.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('website/Account/Login'));

    $this->post(StorefrontUrl::route('website.account.login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(StorefrontUrl::route('website.account.index'));

    $this->assertAuthenticatedAs($user);
});

test('customers can sign out from the storefront', function () {
    $this->actingAs(User::factory()->publicUser()->create())
        ->post(StorefrontUrl::route('website.account.logout'), ['redirect_to' => '/'])
        ->assertRedirect('/');

    $this->assertGuest();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('public users with two factor data are authenticated without two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->publicUser()->withTwoFactor()->create();

    $response = $this->post(StorefrontUrl::route('website.account.login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(StorefrontUrl::route('website.account.index', ['locale' => 'en']));
    $this->assertAuthenticatedAs($user);
});

test('inactive users can not authenticate with valid password', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('website.home'));

    $this->assertGuest();
});

test('backend administrator users are redirected to dashboard after login', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Administrator', 'web'));

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));
});

test('website customers are redirected to home after login', function () {
    $user = User::factory()->publicUser()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('website.home', absolute: false));
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});
