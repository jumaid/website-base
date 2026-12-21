<?php

namespace App\Http\Controllers;

use App\Http\Requests\PushSubscriptionRequest;
use Illuminate\Http\JsonResponse;

/**
 * Saves or removes this browser's Web Push subscription for the signed-in user. Shared by the admin and the
 * storefront; called with `fetch` from `usePushNotifications`, so it answers JSON rather than an Inertia redirect.
 */
class PushSubscriptionController extends Controller
{
    public function store(PushSubscriptionRequest $request): JsonResponse
    {
        $request->user()->updatePushSubscription(
            $request->string('endpoint')->toString(),
            $request->string('keys.p256dh')->toString(),
            $request->string('keys.auth')->toString(),
            $request->filled('content_encoding') ? $request->string('content_encoding')->toString() : 'aes128gcm',
        );

        return response()->json(['subscribed' => true]);
    }

    public function destroy(PushSubscriptionRequest $request): JsonResponse
    {
        $request->user()->deletePushSubscription($request->string('endpoint')->toString());

        return response()->json(['subscribed' => false]);
    }
}
