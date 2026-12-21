<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Http\Requests\Website\AccountNotificationSettingsUpdateRequest;
use App\Services\NotificationPreferenceService;
use App\Support\NotificationTypeRegistry;
use App\Support\StorefrontUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The signed-in customer's notification settings (NTF-003): per type, push and/or email. Type names are translated
 * with the storefront strings (`notification_type.{key}`).
 */
class AccountNotificationController extends Controller
{
    public function __construct(private readonly NotificationPreferenceService $preferences) {}

    public function edit(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return StorefrontUrl::redirect('website.account.login', ['locale' => App::getLocale()]);
        }

        return Inertia::render('website/Account/Notifications', [
            'settings' => $this->preferences->settingsFor($user, NotificationTypeRegistry::AUDIENCE_CUSTOMER),
        ]);
    }

    public function update(AccountNotificationSettingsUpdateRequest $request): RedirectResponse
    {
        $this->preferences->update($request->user(), NotificationTypeRegistry::AUDIENCE_CUSTOMER, $request->preferences());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Notification settings saved.', [], App::getLocale())]);

        return StorefrontUrl::redirect('website.account.notifications', ['locale' => App::getLocale()]);
    }
}
