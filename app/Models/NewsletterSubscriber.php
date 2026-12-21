<?php

namespace App\Models;

use App\Enums\NewsletterSubscriberStatus;
use App\Models\Concerns\Auditable;
use App\Services\MarketingConsentService;
use App\Support\StorefrontUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * An address on the email marketing list (MKT-006). Subscribe and unsubscribe through
 * {@see MarketingConsentService}, which keeps the linked customer's consent log in step.
 *
 * @property NewsletterSubscriberStatus $status
 */
#[Fillable([
    'email',
    'name',
    'locale',
    'customer_id',
    'status',
    'source',
    'unsubscribe_token',
    'subscribed_at',
    'unsubscribed_at',
])]
#[Hidden(['unsubscribe_token'])]
class NewsletterSubscriber extends Model
{
    use Auditable;

    protected static function booted(): void
    {
        static::creating(function (NewsletterSubscriber $subscriber): void {
            $subscriber->unsubscribe_token ??= Str::random(48);
        });
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Link for the footer of marketing emails (MKT-008), in the subscriber's language.
     */
    public function unsubscribeUrl(): string
    {
        return StorefrontUrl::route('website.newsletter.unsubscribe', ['locale' => $this->locale, 'token' => $this->unsubscribe_token]);
    }

    public function isSubscribed(): bool
    {
        return $this->status === NewsletterSubscriberStatus::Subscribed;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => NewsletterSubscriberStatus::class,
            'subscribed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }
}
