<?php

namespace App\Services;

use App\Enums\NewsletterSubscriberStatus;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Marketing consent and opt-out (MKT-006, MKT-008, BR-019) on an **opt-out** basis: customers may receive marketing
 * until they opt out; every choice is kept in the customer's consent log. The newsletter list
 * (`newsletter_subscribers`) is the email marketing list and is kept in step with the consent of the customer(s) that
 * share its email: subscribing records consent, unsubscribing (link, account settings, checkout, staff) records the
 * opt-out everywhere.
 */
class MarketingConsentService
{
    public const string CONSENT_TYPE = 'marketing';

    public const string SOURCE_CHECKOUT = 'website_checkout';

    public const string SOURCE_NEWSLETTER = 'newsletter_signup';

    public const string SOURCE_UNSUBSCRIBE_LINK = 'unsubscribe_link';

    public const string SOURCE_NOTIFICATION_SETTINGS = 'notification_settings';

    public const string SOURCE_STAFF = 'staff';

    /** List entry added when a marketing email first goes to a customer who never opted out (opt-out basis). */
    public const string SOURCE_CUSTOMER_RECORD = 'customer_record';

    /**
     * Whether the customer may receive marketing: the latest marketing consent decides; with none recorded the
     * customer has not opted out.
     */
    public function hasConsent(Customer $customer): bool
    {
        $latest = $this->latestConsent($customer);

        return $latest === null || $latest->consent_given;
    }

    /**
     * Records the customer's choice and mirrors it on the newsletter list. Nothing is written when the choice matches
     * the current state, unless `$alwaysRecord` asks for fresh evidence (e.g. an explicit tick at checkout).
     */
    public function setCustomerConsent(Customer $customer, bool $given, string $source, bool $alwaysRecord = false, ?string $locale = null): void
    {
        DB::transaction(function () use ($customer, $given, $source, $alwaysRecord, $locale): void {
            $this->record($customer, $given, $source, $alwaysRecord);

            if (blank($customer->email)) {
                return;
            }

            $subscriber = $this->findSubscriber((string) $customer->email);

            if ($given) {
                $this->markSubscribed($subscriber ?? new NewsletterSubscriber(['email' => $this->normalise((string) $customer->email)]), $customer->name, $locale, $source, $customer);
            } elseif ($subscriber !== null) {
                $this->markUnsubscribed($subscriber);
            }
        });
    }

    /**
     * Adds (or re-subscribes) an address to the newsletter list and records consent for the customers with that email.
     */
    public function subscribe(string $email, ?string $name, ?string $locale, string $source): NewsletterSubscriber
    {
        return DB::transaction(function () use ($email, $name, $locale, $source): NewsletterSubscriber {
            $email = $this->normalise($email);
            $customers = $this->customersWithEmail($email);

            foreach ($customers as $customer) {
                $this->record($customer, true, $source);
            }

            return $this->markSubscribed(
                $this->findSubscriber($email) ?? new NewsletterSubscriber(['email' => $email]),
                $name,
                $locale,
                $source,
                $customers->first(),
            );
        });
    }

    /**
     * Takes an address off the list and records the opt-out for the customers with that email.
     */
    public function unsubscribe(NewsletterSubscriber $subscriber, string $source): NewsletterSubscriber
    {
        return DB::transaction(function () use ($subscriber, $source): NewsletterSubscriber {
            foreach ($this->customersWithEmail((string) $subscriber->email) as $customer) {
                $this->record($customer, false, $source);
            }

            return $this->markUnsubscribed($subscriber);
        });
    }

    /**
     * The list entry a marketing email to this customer is sent under (its unsubscribe link), or null when they may
     * not be emailed: no email, opted out, or their address was unsubscribed. A customer who never opted out but is
     * not on the list yet is added, without a new consent record, so every marketing email can be unsubscribed from.
     */
    public function subscriberForMarketing(Customer $customer): ?NewsletterSubscriber
    {
        if (blank($customer->email) || ! $this->hasConsent($customer)) {
            return null;
        }

        $subscriber = $this->findSubscriber((string) $customer->email);

        if ($subscriber !== null) {
            return $subscriber->isSubscribed() ? $subscriber : null;
        }

        return NewsletterSubscriber::query()->create([
            'email' => $this->normalise((string) $customer->email),
            'name' => $customer->name,
            'customer_id' => $customer->id,
            'status' => NewsletterSubscriberStatus::Subscribed,
            'source' => self::SOURCE_CUSTOMER_RECORD,
            'subscribed_at' => now(),
        ]);
    }

    public function findSubscriber(string $email): ?NewsletterSubscriber
    {
        return NewsletterSubscriber::query()->where('email', $this->normalise($email))->first();
    }

    private function record(Customer $customer, bool $given, string $source, bool $always = false): void
    {
        if (! $always && $this->hasConsent($customer) === $given) {
            return;
        }

        $customer->consents()->create([
            'consent_type' => self::CONSENT_TYPE,
            'consent_given' => $given,
            'consented_at' => now(),
            'source' => $source,
        ]);

        if ($given) {
            $customer->update(['consent_at' => now()]);
        }
    }

    private function markSubscribed(NewsletterSubscriber $subscriber, ?string $name, ?string $locale, string $source, ?Customer $customer): NewsletterSubscriber
    {
        $wasSubscribed = $subscriber->exists && $subscriber->isSubscribed();

        $subscriber->fill([
            'name' => filled($name) ? $name : $subscriber->name,
            'locale' => $locale ?? $subscriber->locale,
            'customer_id' => $subscriber->customer_id ?? $customer?->id,
            'status' => NewsletterSubscriberStatus::Subscribed,
            'source' => $wasSubscribed ? $subscriber->source : $source,
            'subscribed_at' => $wasSubscribed ? $subscriber->subscribed_at : now(),
            'unsubscribed_at' => null,
        ])->save();

        return $subscriber;
    }

    private function markUnsubscribed(NewsletterSubscriber $subscriber): NewsletterSubscriber
    {
        if ($subscriber->isSubscribed()) {
            $subscriber->update([
                'status' => NewsletterSubscriberStatus::Unsubscribed,
                'unsubscribed_at' => now(),
            ]);
        }

        return $subscriber;
    }

    /**
     * @return Collection<int, Customer>
     */
    private function customersWithEmail(string $email): Collection
    {
        return Customer::query()
            ->whereRaw('lower(email) = ?', [$this->normalise($email)])
            ->orderByRaw('user_id is null')
            ->orderBy('id')
            ->get();
    }

    private function latestConsent(Customer $customer): ?CustomerConsent
    {
        return $customer->consents()
            ->where('consent_type', self::CONSENT_TYPE)
            ->latest('id')
            ->first();
    }

    private function normalise(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
