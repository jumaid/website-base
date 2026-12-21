<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureBackendUser;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Support\Auth\RoleRedirector;
use App\Support\StorefrontUrl;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->alias([
            'active' => EnsureActiveUser::class,
            'backend' => EnsureBackendUser::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        /* Guests hitting /management go to the admin sign-in, everyone else to the storefront one. */
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('management', 'management/*')
            ? route('login')
            : StorefrontUrl::route('website.account.login', ['locale' => app()->getLocale()]));

        /* Signed-in users opening a sign-in page land where their role belongs (dashboard or storefront account). */
        $middleware->redirectUsersTo(function (Request $request): string {
            /** @var User $user */
            $user = $request->user();

            return app(RoleRedirector::class)->urlFor($user);
        });

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
