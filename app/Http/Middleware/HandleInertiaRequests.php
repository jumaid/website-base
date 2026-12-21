<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Management\NotificationController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * The public storefront (and the website-builder preview of it) uses its own root view and stylesheet
     * (`website.blade.php` / `resources/css/website.css`); everything else uses the admin `app` view.
     */
    public function rootView(Request $request): string
    {
        return $request->routeIs('website.*', 'website-builder.preview') ? 'website' : 'app';
    }

    /**
     * Determines the current asset version. The root view is part of it, so an Inertia visit that crosses between the
     * storefront and the admin (e.g. signing in or out) becomes a full page load with the other side's assets.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request).':'.$this->rootView($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'roles' => $request->user()?->roles()?->pluck('name')->values() ?? [],
                'permissions' => $request->user()?->getAllPermissions()?->pluck('name')->values() ?? [],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'push' => [
                'vapidPublicKey' => config('webpush.vapid.public_key'),
                'subscribeUrl' => route('push-subscriptions.store', absolute: false),
            ],
            'notificationBell' => fn (): ?array => $this->notificationBell($request->user()),
        ];
    }

    /**
     * Unread count and latest items for the admin notification bell (backend users only).
     *
     * @return array{unread: int, recent: list<array<string, mixed>>}|null
     */
    private function notificationBell(?User $user): ?array
    {
        if ($user === null || ! $user->is_backend_user) {
            return null;
        }

        return [
            'unread' => $user->unreadNotifications()->count(),
            'recent' => array_values($user->notifications()->limit(8)->get()
                ->map(fn (DatabaseNotification $notification): array => NotificationController::present($notification))
                ->all()),
        ];
    }
}
