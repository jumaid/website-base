<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\CustomerAccountService;
use App\Support\StorefrontUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

/**
 * Customer account portal (OD-11, WEB-012): storefront-styled sign in / register pages (posting to Fortify) and the
 * signed-in customer's account page.
 */
class AccountController extends Controller
{
    public function __construct(
        private readonly CustomerAccountService $customers,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $locale = App::getLocale();

        $user = $request->user();

        if ($user === null) {
            return StorefrontUrl::redirect('website.account.login', ['locale' => $locale]);
        }

        $customer = $this->customers->customerForUser($user);

        return Inertia::render('website/Account/Index', [
            'customer' => ['name' => (string) $customer->name, 'email' => (string) ($customer->email ?? $user->email)],
        ]);
    }

    public function login(Request $request): Response|RedirectResponse
    {
        $locale = App::getLocale();

        if ($request->user() !== null) {
            return StorefrontUrl::redirect('website.account.index', ['locale' => $locale]);
        }

        $this->rememberDestination($request, $locale);

        return Inertia::render('website/Account/Login', [
            'can_reset_password' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function register(Request $request): Response|RedirectResponse
    {
        $locale = App::getLocale();

        if ($request->user() !== null) {
            return StorefrontUrl::redirect('website.account.index', ['locale' => $locale]);
        }

        $this->rememberDestination($request, $locale);

        return Inertia::render('website/Account/Register');
    }

    public function forgotPassword(Request $request): Response
    {
        return Inertia::render('website/Account/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function resetPassword(Request $request, string $token): Response
    {
        return Inertia::render('website/Account/ResetPassword', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Where Fortify sends the customer after signing in.
     */
    private function rememberDestination(Request $request, string $locale): void
    {
        $request->session()->put('url.intended', StorefrontUrl::route('website.account.index', ['locale' => $locale]));
    }
}
