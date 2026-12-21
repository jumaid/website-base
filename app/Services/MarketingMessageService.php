<?php

namespace App\Services;

use App\Enums\MarketingMessageStatus;
use App\Enums\NewsletterSubscriberStatus;
use App\Jobs\SendMarketingMessage;
use App\Models\Customer;
use App\Models\CustomerSegment;
use App\Models\MarketingMessage;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Support\EmailBlocks;
use App\Support\EmailTemplateRegistry;
use App\Support\NotificationTypeRegistry;
use App\Support\StorefrontUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Promotional email and push (MKT-008, NTF "promotional sender"). The audience is a customer segment, or everyone who
 * allows marketing (consenting customers plus the newsletter list). Consent is always enforced, whatever the
 * segment's own rules say: opted-out customers and unsubscribed addresses are never reached; emails go only under a
 * newsletter list entry so each carries its unsubscribe link; account holders' "Offers and news" choices are honoured
 * per channel. Sending runs in {@see SendMarketingMessage}; every recipient reached is logged.
 */
class MarketingMessageService
{
    public const string AUDIENCE_EVERYONE = 'Everyone who allows marketing';

    public function __construct(
        private readonly CustomerSegmentService $segments,
        private readonly MarketingConsentService $consents,
        private readonly NotificationService $notifications,
        private readonly EmailTemplateService $templates,
    ) {}

    /**
     * Records the message and queues its delivery.
     *
     * @param  array{marketing_campaign_id?: int|null, customer_segment_id?: int|null, subject: string, body: string, link_url?: string|null, channels: list<string>}  $data
     */
    public function queue(array $data, ?int $actorId): MarketingMessage
    {
        $segment = filled($data['customer_segment_id'] ?? null) ? CustomerSegment::query()->findOrFail($data['customer_segment_id']) : null;

        $message = MarketingMessage::query()->create([
            'marketing_campaign_id' => $data['marketing_campaign_id'] ?? null,
            'customer_segment_id' => $segment?->id,
            'audience_label' => $segment === null ? self::AUDIENCE_EVERYONE : $segment->name,
            'subject' => $data['subject'],
            'body' => $data['body'],
            'link_url' => $data['link_url'] ?? null,
            'channels' => array_values(array_unique($data['channels'])),
            'status' => MarketingMessageStatus::Queued,
            'sent_by' => $actorId,
        ]);

        SendMarketingMessage::dispatch($message->id);

        return $message;
    }

    /**
     * How many customers (and list-only addresses, for everyone) the audience reaches at most, before channel and
     * per-account choices.
     */
    public function audienceSize(?CustomerSegment $segment): int
    {
        $customers = $this->audience($segment)->count();

        return $segment === null ? $customers + $this->listOnlySubscribers()->count() : $customers;
    }

    /**
     * Sends to every recipient not reached yet, then records the totals.
     */
    public function deliver(MarketingMessage $message): void
    {
        $message->update(['status' => MarketingMessageStatus::Sending]);

        $segment = $message->customer_segment_id === null ? null : $message->segment;

        if ($message->customer_segment_id !== null && $segment === null) {
            $message->update(['status' => MarketingMessageStatus::Failed]);

            return;
        }

        $reachedCustomerIds = $message->recipients()->whereNotNull('customer_id')->pluck('customer_id')->flip();

        $this->audience($segment)->with('user')->chunkById(200, function ($customers) use ($message, $reachedCustomerIds): void {
            foreach ($customers as $customer) {
                if (! $reachedCustomerIds->has($customer->id)) {
                    $this->sendToCustomer($message, $customer);
                }
            }
        });

        if ($segment === null) {
            $this->listOnlySubscribers()->chunkById(200, function ($subscribers) use ($message): void {
                foreach ($subscribers as $subscriber) {
                    $this->sendToSubscriber($message, $subscriber);
                }
            });
        }

        $message->update([
            'status' => MarketingMessageStatus::Sent,
            'recipients_count' => $message->recipients()->count(),
            'emails_count' => $message->recipients()->where('emailed', true)->count(),
            'pushes_count' => $message->recipients()->where('pushed', true)->count(),
            'sent_at' => now(),
        ]);
    }

    private function sendToCustomer(MarketingMessage $message, Customer $customer): void
    {
        $emailedTo = null;
        $pushed = false;

        if (in_array(NotificationTypeRegistry::CHANNEL_MAIL, $message->channels, true)) {
            $subscriber = $this->consents->subscriberForMarketing($customer);

            if ($subscriber !== null
                && ! $this->alreadyEmailed($message, (string) $subscriber->email)
                && $this->email($message, $subscriber, $customer->user, $customer->name)) {
                $emailedTo = $subscriber;
            }
        }

        if (in_array(NotificationTypeRegistry::CHANNEL_PUSH, $message->channels, true)) {
            $pushed = $this->notifications->pushToCustomerRecord(
                $customer,
                NotificationTypeRegistry::CUSTOMER_PROMOTIONS,
                $message->subject,
                Str::limit($message->body, 180),
                $this->linkUrl($message),
                'marketing_message:'.$message->id,
            );
        }

        if ($emailedTo !== null || $pushed) {
            $message->recipients()->create([
                'customer_id' => $customer->id,
                'newsletter_subscriber_id' => $emailedTo?->id,
                'email' => $emailedTo?->email,
                'emailed' => $emailedTo !== null,
                'pushed' => $pushed,
            ]);
        }
    }

    private function sendToSubscriber(MarketingMessage $message, NewsletterSubscriber $subscriber): void
    {
        if (! in_array(NotificationTypeRegistry::CHANNEL_MAIL, $message->channels, true)
            || $this->alreadyEmailed($message, (string) $subscriber->email)) {
            return;
        }

        if ($this->email($message, $subscriber, null, (string) ($subscriber->name ?? ''))) {
            $message->recipients()->create([
                'newsletter_subscriber_id' => $subscriber->id,
                'email' => $subscriber->email,
                'emailed' => true,
            ]);
        }
    }

    private function email(MarketingMessage $message, NewsletterSubscriber $subscriber, ?User $user, string $name): bool
    {
        $locale = $subscriber->locale;
        $link = $this->linkUrl($message);

        $rendered = $this->templates->render(EmailTemplateRegistry::MARKETING_MESSAGE, $locale, [
            'customer_name' => $name,
            'subject' => $message->subject,
            'message_block' => EmailBlocks::paragraphs($message->body),
            'action_button' => $message->link_url === null ? '' : EmailBlocks::button($link, __('Take a look', [], $locale)),
            'unsubscribe_url' => $subscriber->unsubscribeUrl(),
        ]);

        if ($rendered === null) {
            return false;
        }

        return $this->notifications->mailToCustomer($user, (string) $subscriber->email, NotificationTypeRegistry::CUSTOMER_PROMOTIONS, EmailTemplateRegistry::MARKETING_MESSAGE, $rendered);
    }

    private function alreadyEmailed(MarketingMessage $message, string $email): bool
    {
        return $message->recipients()->where('email', $email)->where('emailed', true)->exists();
    }

    /**
     * Customers in the audience, consent enforced.
     *
     * @return Builder<Customer>
     */
    private function audience(?CustomerSegment $segment): Builder
    {
        $rules = $segment === null ? [] : $segment->rules;

        return $this->segments->query([...$rules, 'marketing_consent' => CustomerSegmentService::CONSENT_CONSENTED]);
    }

    /**
     * Newsletter addresses that belong to no customer (everyone audience only).
     *
     * @return Builder<NewsletterSubscriber>
     */
    private function listOnlySubscribers(): Builder
    {
        return NewsletterSubscriber::query()
            ->where('status', NewsletterSubscriberStatus::Subscribed->value)
            ->whereNull('customer_id');
    }

    private function linkUrl(MarketingMessage $message): string
    {
        return $message->link_url ?? StorefrontUrl::route('website.home');
    }
}
