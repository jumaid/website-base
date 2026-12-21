<?php

use Inertia\Testing\AssertableInertia as Assert;

test('the site root serves the storefront home page in the default language', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertViewIs('website')
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Home')
            ->where('storefront.locale.code', 'en'));
});
