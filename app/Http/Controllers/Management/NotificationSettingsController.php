<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\NotificationSettingsUpdateRequest;
use App\Services\NotificationPreferenceService;
use App\Support\DateValueFormatter;
use App\Support\NotificationTypeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use NotificationChannels\WebPush\PushSubscription;

/**
 * Staff notification settings (NTF-003): per type, whether to also get it by push and/or email. Every type always
 * appears in the in-app centre.
 */
class NotificationSettingsController extends Controller
{
    public function __construct(private readonly NotificationPreferenceService $preferences) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('management/profile/Notifications', [
            'settings' => $this->preferences->settingsFor($user, NotificationTypeRegistry::AUDIENCE_STAFF),
            'devices' => $user->pushSubscriptions()->latest('id')->get(['id', 'endpoint', 'created_at'])
                ->map(fn (PushSubscription $subscription): array => [
                    'id' => $subscription->id,
                    'endpoint' => $subscription->endpoint,
                    'service' => (string) parse_url($subscription->endpoint, PHP_URL_HOST),
                    'created_at' => DateValueFormatter::toIso8601String($subscription->getAttribute('created_at')),
                ])
                ->values(),
        ]);
    }

    public function update(NotificationSettingsUpdateRequest $request): RedirectResponse
    {
        $this->preferences->update($request->user(), NotificationTypeRegistry::AUDIENCE_STAFF, $request->preferences());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Notification settings saved.')]);

        return to_route('notification-settings.edit');
    }
}
