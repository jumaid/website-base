<?php

use App\Http\Controllers\ManifestController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\Website\AccountController;
use App\Http\Controllers\Website\AccountNotificationController;
use App\Http\Controllers\Website\ArticleController;
use App\Http\Controllers\Website\CurrencyController;
use App\Http\Controllers\Website\NewsletterController;
use App\Http\Controllers\Website\SitemapController;
use App\Http\Controllers\Website\StorefrontController;
use App\Http\Middleware\HandleStorefrontRequests;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;

require __DIR__.'/management.php';

Route::get('sitemap.xml', SitemapController::class)
    ->middleware('throttle:60,1')
    ->name('website.sitemap');

Route::get('manifest.webmanifest', [ManifestController::class, 'storefront'])->name('manifest.storefront');
Route::get('management/manifest.webmanifest', [ManifestController::class, 'admin'])->name('manifest.admin');

/* Web Push subscriptions of the signed-in user (admin or customer); see usePushNotifications. */
Route::middleware(['auth', 'active', 'throttle:30,1'])->group(function (): void {
    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');
});

Route::post('storefront/currency', CurrencyController::class)
    ->middleware('throttle:30,1')
    ->name('website.currency.update');

/*
 * Public storefront. The default language (English) lives at the site root; every other active language is served
 * under its code (`/dv/...`). Build storefront URLs with App\Support\StorefrontUrl::route(), which picks the right
 * variant. HandleStorefrontRequests resolves the language and 301-redirects `/{default}/...` GETs to the root URL.
 */
$storefrontRoutes = function (): void {
    Route::get('/', [StorefrontController::class, 'home'])->name('home');
    Route::get('pages/{slug}', [StorefrontController::class, 'page'])->name('pages.show');

    Route::get('blog', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('blog/{slug}', [ArticleController::class, 'show'])->name('articles.show');

    Route::post('newsletter', [NewsletterController::class, 'subscribe'])
        ->middleware('throttle:10,1')
        ->name('newsletter.subscribe');
    Route::get('newsletter/unsubscribe/{token}', [NewsletterController::class, 'show'])->name('newsletter.unsubscribe');
    Route::post('newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])
        ->middleware('throttle:10,1')
        ->name('newsletter.unsubscribe.store');

    Route::get('account', [AccountController::class, 'index'])->name('account.index');

    /*
     * Customer sign-in, registration and password reset. They
     * reuse Fortify's controllers and pipeline; the admin equivalents live under /management (config/fortify.php).
     */
    Route::get('account/login', [AccountController::class, 'login'])->name('account.login');
    Route::post('account/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware(['guest', 'throttle:login'])
        ->name('account.login.store');
    Route::post('account/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware('auth')
        ->name('account.logout');
    Route::get('account/register', [AccountController::class, 'register'])->name('account.register');
    Route::post('account/register', [RegisteredUserController::class, 'store'])
        ->middleware(['guest', 'throttle:10,1'])
        ->name('account.register.store');
    Route::get('account/forgot-password', [AccountController::class, 'forgotPassword'])
        ->middleware('guest')
        ->name('account.password.request');
    Route::post('account/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware(['guest', 'throttle:6,1'])
        ->name('account.password.email');
    Route::get('account/reset-password/{token}', [AccountController::class, 'resetPassword'])
        ->middleware('guest')
        ->name('account.password.reset');
    Route::post('account/reset-password', [NewPasswordController::class, 'store'])
        ->middleware(['guest', 'throttle:6,1'])
        ->name('account.password.update');
    Route::get('account/notifications', [AccountNotificationController::class, 'edit'])->name('account.notifications');
    Route::patch('account/notifications', [AccountNotificationController::class, 'update'])
        ->middleware(['auth', 'throttle:20,1'])
        ->name('account.notifications.update');
};

Route::middleware(['throttle:120,1', HandleStorefrontRequests::class])
    ->name('website.')
    ->group($storefrontRoutes);

Route::middleware(['throttle:120,1', HandleStorefrontRequests::class])
    ->prefix('{locale}')
    ->where(['locale' => '[a-z]{2}(?:-[A-Z]{2})?'])
    ->name('website.localized.')
    ->group($storefrontRoutes);
