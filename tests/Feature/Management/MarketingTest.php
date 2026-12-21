<?php

use App\Enums\MarketingMessageStatus;
use App\Mail\TemplatedEmail;
use App\Models\CampaignPlatform;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerSegment;
use App\Models\MarketingCampaign;
use App\Models\MarketingMessage;
use App\Models\NewsletterSubscriber;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\MarketingCampaignService;
use App\Services\MarketingConsentService;
use App\Services\MarketingMessageService;
use App\Support\EmailTemplateRegistry;
use App\Support\NotificationTypeRegistry;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();

    Currency::query()->create(['code' => 'MVR', 'name' => 'Rufiyaa', 'symbol' => 'Rf', 'decimal_places' => 2, 'is_base' => true, 'is_active' => true]);

    $permissions = ['marketing.view', 'marketing.create', 'marketing.update', 'marketing.delete', 'marketing.approve'];

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $this->marketer = User::factory()->create(['is_backend_user' => true]);
    $this->marketer->givePermissionTo($permissions);
});

test('a campaign is created with its platforms and shows on its own page', function (): void {
    $instagram = CampaignPlatform::query()->where('code', 'INSTAGRAM')->sole();
    $tiktok = CampaignPlatform::query()->where('code', 'TIKTOK')->sole();

    $response = $this->actingAs($this->marketer)->post(route('marketing-campaigns.store'), [
        'name' => 'Season launch',
        'objective' => 'launch',
        'status' => 'active',
        'starts_on' => now()->subDays(5)->toDateString(),
        'ends_on' => now()->addDays(5)->toDateString(),
        'budget_amount' => '1000',
        'platform_ids' => [$instagram->id, $tiktok->id],
    ]);

    $campaign = MarketingCampaign::query()->sole();

    $response->assertSessionHasNoErrors()->assertRedirect(route('marketing-campaigns.show', $campaign));

    expect($campaign->reference)->toStartWith('CMP-')
        ->and($campaign->platforms()->pluck('code')->sort()->values()->all())->toBe(['INSTAGRAM', 'TIKTOK']);

    $this->actingAs($this->marketer)
        ->get(route('marketing-campaigns.show', $campaign))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/Marketing/Campaigns/Show')
            ->where('campaign.platform_names', ['Instagram', 'TikTok'])
            ->where('performance.budget', '1000.0000'));

    $this->actingAs($this->marketer)
        ->get(route('marketing-campaigns.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('management/Marketing/Campaigns/Index')->has('campaigns.data', 1));
});

test('campaign validation rejects an end before the start', function (): void {
    $this->actingAs($this->marketer)
        ->post(route('marketing-campaigns.store'), [
            'name' => 'Backwards',
            'objective' => 'sales',
            'status' => 'planned',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->subDay()->toDateString(),
            'platform_ids' => [],
        ])
        ->assertSessionHasErrors('ends_on');
});

test('manual results are recorded, totalled and kept to their campaign', function (): void {
    $campaign = app(MarketingCampaignService::class)->create(['name' => 'Reels', 'objective' => 'awareness', 'status' => 'active', 'starts_on' => now()->toDateString()], $this->marketer->id);
    $other = app(MarketingCampaignService::class)->create(['name' => 'Other', 'objective' => 'awareness', 'status' => 'active', 'starts_on' => now()->toDateString()], $this->marketer->id);

    $this->actingAs($this->marketer)
        ->post(route('marketing-campaigns.metrics.store', $campaign), ['recorded_on' => now()->toDateString()])
        ->assertSessionHasErrors('impressions');

    foreach ([['reach' => 1200, 'revenue' => '400'], ['reach' => 800, 'clicks' => 40]] as $figures) {
        $this->actingAs($this->marketer)
            ->post(route('marketing-campaigns.metrics.store', $campaign), ['recorded_on' => now()->toDateString(), ...$figures])
            ->assertSessionHasNoErrors();
    }

    $metric = $campaign->metrics()->firstOrFail();

    $this->actingAs($this->marketer)
        ->delete(route('marketing-campaigns.metrics.destroy', [$other, $metric]))
        ->assertNotFound();

    $this->actingAs($this->marketer)
        ->get(route('marketing-campaigns.show', $campaign))
        ->assertInertia(fn (Assert $page) => $page
            ->where('performance.reach', 2000)
            ->where('performance.clicks', 40)
            ->where('performance.reported_revenue', '400.0000'));
});

test('segments select customers by profile and marketing choice', function (): void {
    $local = Customer::query()->create(['type' => 'individual', 'name' => 'Local', 'email' => 'local@example.com', 'country' => 'MV']);
    $optedOut = Customer::query()->create(['type' => 'individual', 'name' => 'Opted out', 'email' => 'out@example.com', 'country' => 'MV']);
    Customer::query()->create(['type' => 'business', 'name' => 'Agency', 'email' => 'agency@example.com', 'country' => 'MV']);
    Customer::query()->create(['type' => 'individual', 'name' => 'Overseas', 'email' => 'overseas@example.com', 'country' => 'DE']);
    Customer::query()->create(['user_id' => User::factory()->publicUser()->create()->id, 'type' => 'individual', 'name' => 'Member', 'email' => 'member@example.com', 'country' => 'MV']);
    app(MarketingConsentService::class)->setCustomerConsent($optedOut, false, MarketingConsentService::SOURCE_STAFF);

    $membersOf = function (string $name, array $rules): array {
        $this->actingAs($this->marketer)->post(route('customer-segments.store'), ['name' => $name, 'rules' => $rules])->assertSessionHasNoErrors();

        $members = $this->get(route('customer-segments.show', CustomerSegment::query()->where('name', $name)->sole()))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('management/Marketing/Segments/Show'))
            ->inertiaProps('members.data');

        return array_column($members, 'name');
    };

    expect($membersOf('Local guests', ['customer_type' => 'individual', 'country' => 'mv', 'has_account' => '0', 'marketing_consent' => 'consented']))->toBe([$local->name])
        ->and($membersOf('Opted out', ['marketing_consent' => 'opted_out']))->toBe(['Opted out'])
        ->and($membersOf('Members', ['has_account' => '1', 'marketing_consent' => 'any']))->toBe(['Member']);
});

test('a message reaches only customers who allow marketing, by the channels they allow, and is logged once', function (): void {
    Mail::fake();
    Notification::fake();
    config(['webpush.vapid.public_key' => 'test-public-key']);

    $consents = app(MarketingConsentService::class);
    $segment = CustomerSegment::query()->create(['name' => 'Individuals', 'rules' => ['customer_type' => 'individual']]);

    $guest = Customer::query()->create(['type' => 'individual', 'name' => 'Guest Buyer', 'email' => 'guest@example.com']);
    $optedOut = Customer::query()->create(['type' => 'individual', 'name' => 'Opted Out', 'email' => 'out@example.com']);
    $shopper = User::factory()->create(['is_backend_user' => false, 'email' => 'shopper@example.com']);
    Customer::query()->create(['user_id' => $shopper->id, 'type' => 'individual', 'name' => 'Member', 'email' => 'shopper@example.com']);
    $shopper->updatePushSubscription('https://push.example.com/shopper', 'key', 'token');
    NotificationPreference::query()->create(['user_id' => $shopper->id, 'type' => NotificationTypeRegistry::CUSTOMER_PROMOTIONS, 'channel' => 'mail', 'enabled' => false]);
    NotificationPreference::query()->create(['user_id' => $shopper->id, 'type' => NotificationTypeRegistry::CUSTOMER_PROMOTIONS, 'channel' => 'push', 'enabled' => true]);

    $consents->setCustomerConsent($optedOut, false, MarketingConsentService::SOURCE_STAFF);

    $this->actingAs($this->marketer)->post(route('marketing-messages.store'), [
        'customer_segment_id' => $segment->id,
        'subject' => 'Low season week',
        'body' => "New low season rates.\n\nBook by Friday.",
        'link_url' => 'https://hotel.example/offers/low-season',
        'channels' => ['mail', 'push'],
    ])->assertSessionHasNoErrors();

    $message = MarketingMessage::query()->sole();

    expect($message->status)->toBe(MarketingMessageStatus::Sent)
        ->and($message->recipients_count)->toBe(2)
        ->and($message->emails_count)->toBe(1)
        ->and($message->pushes_count)->toBe(1)
        ->and($message->audience_label)->toBe('Individuals');

    $subscriber = NewsletterSubscriber::query()->where('email', 'guest@example.com')->sole();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(TemplatedEmail::class, fn (TemplatedEmail $mail): bool => $mail->templateKey === EmailTemplateRegistry::MARKETING_MESSAGE
        && $mail->hasTo('guest@example.com')
        && str_contains($mail->renderedHtml, e($subscriber->unsubscribeUrl()))
        && str_contains($mail->renderedHtml, 'Book by Friday.'));
    Notification::assertSentTo($shopper, AppNotification::class, fn (AppNotification $notification): bool => $notification->notificationType === NotificationTypeRegistry::CUSTOMER_PROMOTIONS
        && $notification->url === 'https://hotel.example/offers/low-season');
    Notification::assertNothingSentTo($optedOut);

    $message->update(['status' => MarketingMessageStatus::Sending]);
    app(MarketingMessageService::class)->deliver($message->fresh());

    Mail::assertQueuedCount(1);
    expect($message->fresh()->recipients_count)->toBe(2);

    $this->actingAs($this->marketer)
        ->get(route('marketing-messages.show', $message))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('management/Marketing/Messages/Show')->where('recipients.total', 2));
});

test('a message to everyone also reaches newsletter addresses without a customer', function (): void {
    Mail::fake();

    app(MarketingConsentService::class)->subscribe('list-only@example.com', 'List Only', 'en', MarketingConsentService::SOURCE_NEWSLETTER);
    $unsubscribed = app(MarketingConsentService::class)->subscribe('gone@example.com', null, 'en', MarketingConsentService::SOURCE_NEWSLETTER);
    app(MarketingConsentService::class)->unsubscribe($unsubscribed, MarketingConsentService::SOURCE_UNSUBSCRIBE_LINK);

    $this->actingAs($this->marketer)->post(route('marketing-messages.store'), [
        'subject' => 'News',
        'body' => 'Hello.',
        'channels' => ['mail'],
    ])->assertSessionHasNoErrors();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(TemplatedEmail::class, fn (TemplatedEmail $mail): bool => $mail->hasTo('list-only@example.com'));
    expect(MarketingMessage::query()->sole()->audience_label)->toBe(MarketingMessageService::AUDIENCE_EVERYONE);
});

test('sending a message needs the marketing approval permission', function (): void {
    $editor = User::factory()->create(['is_backend_user' => true]);
    $editor->givePermissionTo(['marketing.view', 'marketing.create', 'marketing.update']);

    $this->actingAs($editor)
        ->post(route('marketing-messages.store'), ['subject' => 'Hi', 'body' => 'Hello.', 'channels' => ['mail']])
        ->assertForbidden();

    $this->actingAs($editor)
        ->get(route('marketing-messages.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('management/Marketing/Messages/Index')->where('permissions.can_send', false));

    expect(MarketingMessage::query()->count())->toBe(0);
});

test('campaign platforms are managed under reference data', function (): void {
    Permission::findOrCreate('settings.manage', 'web');
    $admin = User::factory()->create(['is_backend_user' => true]);
    $admin->givePermissionTo('settings.manage');

    $this->actingAs($admin)
        ->post(route('reference-data.store', 'campaign-platforms'), ['code' => 'PINTEREST', 'name' => 'Pinterest', 'is_active' => true])
        ->assertSessionHasNoErrors();

    expect(CampaignPlatform::query()->pluck('code')->all())->toContain('INSTAGRAM', 'FACEBOOK', 'TIKTOK', 'X', 'PINTEREST');
});
