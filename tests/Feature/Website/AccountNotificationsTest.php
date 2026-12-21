<?php

use App\Mail\TemplatedEmail;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\Language;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\NotificationService;
use App\Support\EmailTemplateRegistry;
use App\Support\NotificationTypeRegistry;
use App\Support\StorefrontUrl;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use NotificationChannels\WebPush\WebPushChannel;

beforeEach(function (): void {
    $this->withoutVite();
    Mail::fake();

    Language::query()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_rtl' => false, 'is_active' => true, 'is_default' => true]);

    $this->shopper = User::factory()->create(['is_backend_user' => false, 'email' => 'aisha@example.com']);
    $this->customer = Customer::query()->create(['user_id' => $this->shopper->id, 'type' => 'individual', 'name' => 'Aisha Ali', 'email' => 'aisha@example.com']);
});

test('guests are sent to sign in before seeing notification settings', function (): void {
    $this->get(StorefrontUrl::route('website.account.notifications', ['locale' => 'en']))
        ->assertRedirect(StorefrontUrl::route('website.account.login', ['locale' => 'en']));
});

test('customers see their notification types with their defaults', function (): void {
    $this->actingAs($this->shopper)
        ->get(StorefrontUrl::route('website.account.notifications', ['locale' => 'en']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Account/Notifications')
            ->has('settings', 1)
            ->where('settings.0.key', NotificationTypeRegistry::CUSTOMER_PROMOTIONS)
            ->where('settings.0.channels.push.enabled', true)
            ->where('settings.0.channels.mail.enabled', true));
});

test('offers are on until the customer opts out, and opting back in records fresh consent', function (): void {
    $update = fn (bool $enabled) => $this->actingAs($this->shopper)
        ->patch(StorefrontUrl::route('website.account.notifications.update', ['locale' => 'en']), ['preferences' => [
            NotificationTypeRegistry::CUSTOMER_PROMOTIONS => ['push' => false, 'mail' => $enabled],
        ]])
        ->assertSessionHasNoErrors();

    $update(false);

    expect(CustomerConsent::query()->where('customer_id', $this->customer->id)->latest('id')->first())
        ->consent_type->toBe('marketing')
        ->consent_given->toBeFalse()
        ->source->toBe('notification_settings');

    $update(true);

    expect(CustomerConsent::query()->where('customer_id', $this->customer->id)->latest('id')->first()->consent_given)->toBeTrue()
        ->and(CustomerConsent::query()->count())->toBe(2)
        ->and(NotificationPreference::query()->where('user_id', $this->shopper->id)->where('type', NotificationTypeRegistry::CUSTOMER_PROMOTIONS)->where('channel', 'mail')->value('enabled'))->toBeTrue();
});

test('customer emails follow the account choice, and guests without an account always get them', function (): void {
    $this->actingAs($this->shopper)
        ->patch(StorefrontUrl::route('website.account.notifications.update', ['locale' => 'en']), ['preferences' => [
            NotificationTypeRegistry::CUSTOMER_PROMOTIONS => ['push' => true, 'mail' => false],
        ]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(StorefrontUrl::route('website.account.notifications', ['locale' => 'en']));

    $notifications = app(NotificationService::class);
    $rendered = ['subject' => 'News', 'html' => '<p>News</p>', 'locale' => 'en'];

    expect($notifications->mailToCustomer($this->shopper->fresh(), 'aisha@example.com', NotificationTypeRegistry::CUSTOMER_PROMOTIONS, EmailTemplateRegistry::MARKETING_MESSAGE, $rendered))->toBeFalse()
        ->and($notifications->mailToCustomer(null, 'guest@example.com', NotificationTypeRegistry::CUSTOMER_PROMOTIONS, EmailTemplateRegistry::MARKETING_MESSAGE, $rendered))->toBeTrue();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(TemplatedEmail::class, fn (TemplatedEmail $mail): bool => $mail->hasTo('guest@example.com'));
});

test('pushes reach a customer account, or the browsers subscribed on a guest customer record', function (): void {
    Notification::fake();
    config(['webpush.vapid.public_key' => 'test-public-key']);
    $this->shopper->updatePushSubscription('https://push.example.com/phone', 'key', 'token');
    $guest = Customer::query()->create(['type' => 'individual', 'name' => 'Guest', 'email' => 'guest@example.com']);
    $push = fn (Customer $customer): bool => app(NotificationService::class)
        ->pushToCustomerRecord($customer, NotificationTypeRegistry::CUSTOMER_PROMOTIONS, 'News', 'Low season rates.', 'https://hotel.example/offers', 'customer:'.$customer->id);

    expect($push($this->customer))->toBeTrue()
        ->and($push($guest))->toBeFalse();

    $guest->updatePushSubscription('https://push.example.com/guest', 'key', 'token');

    expect($push($guest))->toBeTrue();

    foreach ([$this->shopper, $guest] as $recipient) {
        Notification::assertSentTo($recipient, AppNotification::class, fn (AppNotification $notification): bool => $notification->channels === [WebPushChannel::class]);
    }
});
