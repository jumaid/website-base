<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Support\Auth\RoleRedirector;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     */
    public function toResponse($request)
    {
        /** @var User|null $user */
        $user = $request->user();

        $target = $user === null
            ? route('website.home')
            : app(RoleRedirector::class)->urlFor($user);

        return $request->wantsJson()
            ? new JsonResponse('', 201)
            : redirect()->intended($target);
    }
}
