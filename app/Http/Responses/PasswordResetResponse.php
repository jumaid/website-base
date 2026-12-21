<?php

namespace App\Http\Responses;

use App\Support\StorefrontUrl;
use Illuminate\Support\Facades\App;
use Laravel\Fortify\Http\Responses\PasswordResetResponse as FortifyPasswordResetResponse;

/**
 * After a successful password reset, send the user to the sign-in page they reset from: the storefront one for
 * `website.*` routes, otherwise the admin one (Fortify's default).
 */
class PasswordResetResponse extends FortifyPasswordResetResponse
{
    public function toResponse($request)
    {
        if ($request->wantsJson() || ! $request->routeIs('website.*')) {
            return parent::toResponse($request);
        }

        return StorefrontUrl::redirect('website.account.login', ['locale' => App::getLocale()])
            ->with('status', trans($this->status));
    }
}
