<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\RedirectIfBackendTwoFactorAuthenticatable;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use App\Http\Responses\PasswordResetResponse;
use App\Http\Responses\RegisterResponse;
use App\Mail\TemplatedEmail;
use App\Models\User;
use App\Services\EmailTemplateService;
use App\Support\EmailBlocks;
use App\Support\EmailTemplateRegistry;
use App\Support\StorefrontUrl;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\PasswordResetResponse as PasswordResetResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
        $this->app->singleton(PasswordResetResponseContract::class, PasswordResetResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configurePasswordResetEmail();
    }

    /**
     * Password reset emails use the editable, multilingual "password_reset" template (§3.6). Staff get the admin
     * reset page (`/management/reset-password/…`), customers the storefront one in the current language.
     */
    private function configurePasswordResetEmail(): void
    {
        ResetPassword::toMailUsing(function (User $notifiable, string $token): TemplatedEmail {
            $parameters = ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()];
            $url = $notifiable->is_backend_user
                ? route('password.reset', $parameters)
                : StorefrontUrl::route('website.account.password.reset', [...$parameters, 'locale' => app()->getLocale()]);

            /** @var array{subject: string, html: string, locale: string} $rendered */
            $rendered = app(EmailTemplateService::class)->render(EmailTemplateRegistry::PASSWORD_RESET, app()->getLocale(), [
                'user_name' => (string) $notifiable->name,
                'reset_url' => $url,
                'reset_button' => EmailBlocks::button($url, __('Reset password')),
                'expires_in_minutes' => (string) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60),
            ]);

            return (new TemplatedEmail(EmailTemplateRegistry::PASSWORD_RESET, $rendered['subject'], $rendered['html'], $rendered['locale']))
                ->to($notifiable->getEmailForPasswordReset());
        });
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::query()->where('email', $request->string('email')->lower()->value())->first();

            if ($user === null || ! Hash::check($request->password, $user->password) || ! $user->is_active) {
                return null;
            }

            // The admin sign-in (/management/login) is for staff only; customers sign in on the storefront.
            if (! $user->is_backend_user && ! $request->routeIs('website.*')) {
                throw ValidationException::withMessages([
                    Fortify::username() => __('This account can not sign in here. Please sign in on the website.'),
                ]);
            }

            if (config('hashing.rehash_on_login', true) && Hash::needsRehash($user->password)) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                ])->save();
            }

            return $user;
        });

        Fortify::authenticateThrough(function (Request $request): array {
            return array_filter([
                config('fortify.limiters.login') ? null : EnsureLoginIsNotThrottled::class,
                config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
                Features::enabled(Features::twoFactorAuthentication()) ? RedirectIfBackendTwoFactorAuthenticatable::class : null,
                AttemptToAuthenticate::class,
                PrepareAuthenticatedSession::class,
            ]);
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

    }
}
