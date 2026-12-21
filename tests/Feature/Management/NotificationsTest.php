<?php

use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\NotificationService;
use App\Services\SystemAlertService;
use App\Support\NotificationTypeRegistry;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use NotificationChannels\WebPush\WebPushChannel;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();

    Permission::findOrCreate('audit.view', 'web');

    $this->staffMember = User::factory()->create();
    $this->staffMember->givePermissionTo('audit.view');
});

/**
 * Stores an in-app notification for the user, as `NotificationService::notifyStaff()` would.
 */
function storedNotification(User $user, string $title = 'Background job failed', ?string $url = null): DatabaseNotification
{
    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NotificationTypeRegistry::STAFF_JOB_FAILED,
        'data' => ['title' => $title, 'body' => 'Body', 'url' => $url ?? route('dashboard'), 'subject_key' => null],
    ]);

    return $user->notifications()->latest()->firstOrFail();
}

test('staff notifications follow each user\'s push and email choices and are always stored in-app', function (): void {
    Notification::fake();
    config(['webpush.vapid.public_key' => 'test-public-key']);

    $pushOnly = User::factory()->create();
    $pushOnly->givePermissionTo('audit.view');
    NotificationPreference::factory()->for($pushOnly)->create(['type' => NotificationTypeRegistry::STAFF_JOB_FAILED, 'channel' => 'push', 'enabled' => true]);
    NotificationPreference::factory()->for($pushOnly)->create(['type' => NotificationTypeRegistry::STAFF_JOB_FAILED, 'channel' => 'mail', 'enabled' => false]);
    $pushOnly->updatePushSubscription('https://push.example.com/push-only', 'key', 'token');

    $emailOnly = User::factory()->create();
    $emailOnly->givePermissionTo('audit.view');
    $emailOnly->updatePushSubscription('https://push.example.com/email-only', 'key', 'token');
    NotificationPreference::factory()->for($emailOnly)->create(['type' => NotificationTypeRegistry::STAFF_JOB_FAILED, 'channel' => 'push', 'enabled' => false]);
    NotificationPreference::factory()->for($emailOnly)->create(['type' => NotificationTypeRegistry::STAFF_JOB_FAILED, 'channel' => 'mail', 'enabled' => true]);

    $withoutPermission = User::factory()->create();

    $inactive = User::factory()->create(['is_active' => false]);
    $inactive->givePermissionTo('audit.view');

    $sent = app(NotificationService::class)->notifyStaff(NotificationTypeRegistry::STAFF_JOB_FAILED, 'Background job failed', 'SMTP down', route('dashboard'));

    expect($sent)->toBe(3);
    Notification::assertSentTo($pushOnly, AppNotification::class, fn (AppNotification $notification): bool => $notification->channels === ['database', WebPushChannel::class]);
    Notification::assertSentTo($emailOnly, AppNotification::class, fn (AppNotification $notification): bool => $notification->channels === ['database', 'mail']
        && str_contains((string) $notification->mail['html'], 'SMTP down'));
    Notification::assertNotSentTo([$inactive, $withoutPermission], AppNotification::class);
});

test('push is skipped for users without a subscribed device', function (): void {
    Notification::fake();
    config(['webpush.vapid.public_key' => 'test-public-key']);

    app(NotificationService::class)->notifyStaff(NotificationTypeRegistry::STAFF_JOB_FAILED, 'Background job failed', 'Body', route('dashboard'));

    Notification::assertSentTo($this->staffMember, AppNotification::class, fn (AppNotification $notification): bool => ! in_array(WebPushChannel::class, $notification->channels, true));
});

test('the settings page lists only the types the user can receive', function (): void {
    $this->actingAs($this->staffMember)
        ->get(route('notification-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/profile/Notifications')
            ->has('settings', 1)
            ->where('settings.0.key', NotificationTypeRegistry::STAFF_JOB_FAILED)
            ->where('settings.0.channels.push.enabled', false)
            ->where('settings.0.channels.mail.enabled', true));

    $this->actingAs(User::factory()->create())
        ->get(route('notification-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->has('settings', 0));
});

test('saving settings stores push and email choices and ignores types the user cannot receive', function (): void {
    $preferences = [NotificationTypeRegistry::STAFF_JOB_FAILED => ['push' => false, 'mail' => true]];

    foreach ([$this->staffMember, User::factory()->create()] as $user) {
        $this->actingAs($user)
            ->patch(route('notification-settings.update'), ['preferences' => $preferences])
            ->assertRedirect(route('notification-settings.edit'))
            ->assertSessionHasNoErrors();
    }

    expect(NotificationPreference::query()->orderBy('channel')->get(['user_id', 'type', 'channel', 'enabled'])->toArray())
        ->toBe([
            ['user_id' => $this->staffMember->id, 'type' => NotificationTypeRegistry::STAFF_JOB_FAILED, 'channel' => 'mail', 'enabled' => true],
            ['user_id' => $this->staffMember->id, 'type' => NotificationTypeRegistry::STAFF_JOB_FAILED, 'channel' => 'push', 'enabled' => false],
        ]);
});

test('settings reject unknown notification types', function (): void {
    $this->actingAs($this->staffMember)
        ->patch(route('notification-settings.update'), ['preferences' => ['staff_unknown' => ['push' => true]]])
        ->assertSessionHasErrors('preferences');

    expect(NotificationPreference::query()->count())->toBe(0);
});

test('the notification centre shows only the user\'s own notifications', function (): void {
    storedNotification($this->staffMember, 'Mine');
    storedNotification(User::factory()->create(), 'Someone else\'s');

    $this->actingAs($this->staffMember)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Notifications/Index')
            ->has('notifications.data', 1)
            ->where('notifications.data.0.title', 'Mine')
            ->where('notificationBell.unread', 1));
});

test('opening a notification marks it read and goes to its record', function (): void {
    $notification = storedNotification($this->staffMember, url: route('failed-jobs.index'));

    $this->actingAs($this->staffMember)
        ->post(route('notifications.open', $notification->id))
        ->assertRedirect(route('failed-jobs.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('opening a notification with an external link stays in the notification centre', function (): void {
    $notification = storedNotification($this->staffMember, url: 'https://evil.example.com/phish');

    $this->actingAs($this->staffMember)
        ->post(route('notifications.open', $notification->id))
        ->assertRedirect(route('notifications.index'));
});

test('users cannot read or delete another user\'s notification', function (): void {
    $notification = storedNotification(User::factory()->create());

    $this->actingAs($this->staffMember)->patch(route('notifications.read', $notification->id))->assertNotFound();
    $this->actingAs($this->staffMember)->delete(route('notifications.destroy', $notification->id))->assertNotFound();

    expect($notification->fresh())->not->toBeNull()->read_at->toBeNull();
});

test('mark all read clears the unread count', function (): void {
    storedNotification($this->staffMember);
    storedNotification($this->staffMember);

    $this->actingAs($this->staffMember)->patch(route('notifications.read-all'))->assertRedirect();

    expect($this->staffMember->unreadNotifications()->count())->toBe(0);
});

test('failed job alerts are throttled', function (): void {
    Notification::fake();
    $admin = User::factory()->create();
    $admin->givePermissionTo('audit.view');

    $alerts = app(SystemAlertService::class);
    $alerts->jobFailed('App\\Notifications\\AppNotification', new RuntimeException('SMTP down'));
    $alerts->jobFailed('App\\Notifications\\AppNotification', new RuntimeException('SMTP still down'));

    Notification::assertSentToTimes($admin, AppNotification::class, 1);
    Notification::assertSentTo($admin, AppNotification::class, fn (AppNotification $notification): bool => str_contains($notification->body, 'SMTP down'));
});

test('the failed jobs page needs the monitoring permission', function (): void {
    $this->actingAs(User::factory()->create())->get(route('failed-jobs.index'))->assertForbidden();
});

test('failed jobs can be listed and deleted', function (): void {
    $admin = User::factory()->create();
    $admin->givePermissionTo('audit.view');
    DB::table('failed_jobs')->insert([
        'uuid' => $uuid = (string) Str::uuid(),
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode(['displayName' => 'App\\Notifications\\AppNotification']),
        'exception' => "RuntimeException: SMTP down\n#0 trace",
        'failed_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('failed-jobs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/FailedJobs/Index')
            ->where('jobs.data.0.name', 'App\\Notifications\\AppNotification')
            ->where('jobs.data.0.error', 'RuntimeException: SMTP down'));

    $this->actingAs($admin)->delete(route('failed-jobs.destroy', $uuid))->assertRedirect();

    expect(DB::table('failed_jobs')->count())->toBe(0);
});

test('a browser push subscription is saved for and removed from the signed-in user', function (): void {
    $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123';

    $this->actingAs($this->staffMember)
        ->postJson(route('push-subscriptions.store'), ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'public-key', 'auth' => 'auth-token'], 'content_encoding' => 'aes128gcm'])
        ->assertOk();

    expect($this->staffMember->pushSubscriptions()->sole())
        ->endpoint->toBe($endpoint)
        ->public_key->toBe('public-key');

    $this->actingAs($this->staffMember)
        ->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => $endpoint])
        ->assertOk();

    expect($this->staffMember->pushSubscriptions()->count())->toBe(0);
});

test('push subscriptions need a signed-in user and an https endpoint', function (): void {
    $this->postJson(route('push-subscriptions.store'), ['endpoint' => 'https://push.example.com/x', 'keys' => ['p256dh' => 'k', 'auth' => 'a']])
        ->assertUnauthorized();

    $this->actingAs($this->staffMember)
        ->postJson(route('push-subscriptions.store'), ['endpoint' => 'http://push.example.com/x', 'keys' => ['p256dh' => 'k', 'auth' => 'a']])
        ->assertJsonValidationErrors('endpoint');
});

test('both app manifests are served', function (): void {
    $this->get(route('manifest.admin'))
        ->assertOk()
        ->assertJsonPath('start_url', '/management/dashboard')
        ->assertJsonPath('scope', '/management/');

    $this->get(route('manifest.storefront'))
        ->assertOk()
        ->assertJsonPath('start_url', '/');
});
