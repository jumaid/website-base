<?php

use App\Enums\NewsletterSubscriberStatus;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\Language;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Services\MarketingConsentService;
use App\Support\StorefrontUrl;
use App\Support\WebsiteBuilder\BlockRegistry;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();

    Language::query()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_rtl' => false, 'is_active' => true, 'is_default' => true]);
    Currency::query()->create(['code' => 'MVR', 'name' => 'Rufiyaa', 'symbol' => 'Rf', 'decimal_places' => 2, 'is_base' => true, 'is_active' => true]);
});

function subscribeToNewsletter(array $data): TestResponse
{
    return test()->from(StorefrontUrl::route('website.home', ['locale' => 'en']))
        ->post(StorefrontUrl::route('website.newsletter.subscribe', ['locale' => 'en']), $data);
}

test('the builder offers a newsletter signup block', function (): void {
    expect(collect(BlockRegistry::all())->pluck('type'))->toContain('newsletter');
});

test('signing up adds the address to the list and records consent on the matching customer', function (): void {
    $customer = Customer::query()->create(['type' => 'individual', 'name' => 'Aisha Ali', 'email' => 'aisha@example.com']);
    $customer->consents()->create(['consent_type' => 'marketing', 'consent_given' => false, 'consented_at' => now()->subDay(), 'source' => 'website_checkout']);

    subscribeToNewsletter(['email' => ' Aisha@Example.com ', 'name' => 'Aisha'])->assertSessionHasNoErrors();

    $subscriber = NewsletterSubscriber::query()->sole();

    expect($subscriber->email)->toBe('aisha@example.com')
        ->and($subscriber->status)->toBe(NewsletterSubscriberStatus::Subscribed)
        ->and($subscriber->source)->toBe(MarketingConsentService::SOURCE_NEWSLETTER)
        ->and($subscriber->customer_id)->toBe($customer->id)
        ->and(app(MarketingConsentService::class)->hasConsent($customer))->toBeTrue();
});

test('the honeypot silently drops bot sign-ups and an email is required', function (): void {
    subscribeToNewsletter(['email' => 'bot@example.com', 'website' => 'https://spam.example'])->assertSessionHasNoErrors();
    subscribeToNewsletter(['email' => 'not-an-email'])->assertSessionHasErrors('email');

    expect(NewsletterSubscriber::query()->count())->toBe(0);
});

test('the unsubscribe link opts the address and its customer out', function (): void {
    $customer = Customer::query()->create(['type' => 'individual', 'name' => 'Aisha Ali', 'email' => 'aisha@example.com']);
    $subscriber = app(MarketingConsentService::class)->subscribe('aisha@example.com', null, 'en', MarketingConsentService::SOURCE_NEWSLETTER);
    $url = StorefrontUrl::route('website.newsletter.unsubscribe', ['locale' => 'en', 'token' => $subscriber->unsubscribe_token]);

    expect($subscriber->unsubscribeUrl())->toBe($url);

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Newsletter/Unsubscribe')
            ->where('subscriber.subscribed', true)
            ->where('subscriber.email', 'ai•••@example.com'));

    expect($subscriber->fresh()->isSubscribed())->toBeTrue();

    $this->from($url)->post(StorefrontUrl::route('website.newsletter.unsubscribe.store', ['locale' => 'en', 'token' => $subscriber->unsubscribe_token]))
        ->assertRedirect($url);

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriberStatus::Unsubscribed)
        ->and(app(MarketingConsentService::class)->hasConsent($customer))->toBeFalse()
        ->and(CustomerConsent::query()->latest('id')->first()->source)->toBe(MarketingConsentService::SOURCE_UNSUBSCRIBE_LINK);

    $this->get(StorefrontUrl::route('website.newsletter.unsubscribe', ['locale' => 'en', 'token' => 'unknown']))->assertNotFound();
});

test('customers are opted in until they opt out, and opting out at checkout takes them off the list', function (): void {
    $customer = Customer::query()->create(['type' => 'individual', 'name' => 'Aisha Ali', 'email' => 'aisha@example.com']);
    $consents = app(MarketingConsentService::class);

    expect($consents->hasConsent($customer))->toBeTrue();

    $consents->setCustomerConsent($customer, true, MarketingConsentService::SOURCE_CHECKOUT, alwaysRecord: true);

    expect(NewsletterSubscriber::query()->sole()->isSubscribed())->toBeTrue()
        ->and($customer->consents()->count())->toBe(1);

    $consents->setCustomerConsent($customer, false, MarketingConsentService::SOURCE_CHECKOUT);

    expect($consents->hasConsent($customer))->toBeFalse()
        ->and(NewsletterSubscriber::query()->sole()->isSubscribed())->toBeFalse();
});

test('marketing staff manage the subscriber list', function (): void {
    foreach (['marketing.view', 'marketing.create', 'marketing.update', 'marketing.delete'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $staff = User::factory()->create(['is_backend_user' => true]);
    $staff->givePermissionTo(['marketing.view', 'marketing.create', 'marketing.update', 'marketing.delete']);

    $this->actingAs($staff)
        ->post(route('newsletter-subscribers.store'), ['email' => 'Hawwa@example.com', 'name' => 'Hawwa', 'locale' => 'en', 'status' => 'subscribed'])
        ->assertSessionHasNoErrors();

    $subscriber = NewsletterSubscriber::query()->sole();

    expect($subscriber->email)->toBe('hawwa@example.com')
        ->and($subscriber->source)->toBe(MarketingConsentService::SOURCE_STAFF);

    $this->actingAs($staff)
        ->get(route('newsletter-subscribers.index', ['search' => 'hawwa']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/NewsletterSubscribers/Index')
            ->has('subscribers.data', 1)
            ->where('counts.subscribed', 1));

    $this->actingAs($staff)
        ->patch(route('newsletter-subscribers.update', $subscriber), ['name' => 'Hawwa M', 'status' => 'unsubscribed'])
        ->assertSessionHasNoErrors();

    expect($subscriber->fresh())
        ->name->toBe('Hawwa M')
        ->status->toBe(NewsletterSubscriberStatus::Unsubscribed);

    $this->actingAs($staff)->delete(route('newsletter-subscribers.destroy', $subscriber))->assertSessionHasNoErrors();

    expect(NewsletterSubscriber::query()->count())->toBe(0);

    $this->actingAs(User::factory()->create(['is_backend_user' => true]))
        ->get(route('newsletter-subscribers.index'))
        ->assertForbidden();
});
