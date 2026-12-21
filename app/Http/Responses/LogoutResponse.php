<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

/**
 * After sign-out, return to the same-site path given in `redirect_to` (the storefront sends its home page), otherwise
 * to the site root. Only relative paths are honoured, so it can't be used as an open redirect.
 */
class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        $target = (string) $request->input('redirect_to', '');

        return redirect(preg_match('#^/(?![/\\\\])#', $target) === 1 ? $target : '/');
    }
}
