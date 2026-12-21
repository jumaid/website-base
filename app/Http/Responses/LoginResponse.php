<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Support\Auth\RoleRedirector;
use App\Support\StorefrontUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response that represents the object. Signing in on the storefront falls back to the customer's
     * account; the admin sign-in falls back to the user's role landing page.
     */
    public function toResponse($request)
    {
        /** @var User|null $user */
        $user = $request->user();

        $target = match (true) {
            $user === null => route('website.home'),
            $request->routeIs('website.*') => StorefrontUrl::route('website.account.index', ['locale' => App::getLocale()]),
            default => app(RoleRedirector::class)->urlFor($user),
        };

        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false])
            : redirect()->intended($target);
    }
}
