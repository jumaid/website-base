<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('public users cannot access the backend dashboard', function () {
    $user = User::factory()->publicUser()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertForbidden();
});
