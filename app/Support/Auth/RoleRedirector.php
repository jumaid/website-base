<?php

namespace App\Support\Auth;

use App\Models\User;
use App\Support\StorefrontUrl;

class RoleRedirector
{
    public function routeNameFor(User $user): string
    {
        if (! $user->is_backend_user) {
            return 'website.home';
        }

        return 'dashboard';
    }

    /**
     * Where a user lands after signing in or registering: storefront customers go to their account, staff to their
     * portal route.
     */
    public function urlFor(User $user): string
    {
        if (! $user->is_backend_user) {
            return StorefrontUrl::route('website.account.index');
        }

        return route($this->routeNameFor($user));
    }
}
