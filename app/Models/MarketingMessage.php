<?php

namespace App\Models;

use App\Enums\MarketingMessageStatus;
use App\Models\Concerns\Auditable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A promotional email and/or push sent to a customer segment or to everyone who allows marketing (MKT-008).
 *
 * @property list<string> $channels
 * @property MarketingMessageStatus $status
 * @property int $recipients_count
 * @property int $emails_count
 * @property int $pushes_count
 * @property CarbonImmutable|null $sent_at
 */
#[Fillable([
    'marketing_campaign_id',
    'customer_segment_id',
    'audience_label',
    'subject',
    'body',
    'link_url',
    'channels',
    'status',
    'recipients_count',
    'emails_count',
    'pushes_count',
    'sent_by',
    'sent_at',
])]
class MarketingMessage extends Model
{
    use Auditable;

    /**
     * Mirrors the column defaults so new instances behave the same before and after saving.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'queued',
        'recipients_count' => 0,
        'emails_count' => 0,
        'pushes_count' => 0,
    ];

    /**
     * @return BelongsTo<MarketingCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'marketing_campaign_id');
    }

    /**
     * @return BelongsTo<CustomerSegment, $this>
     */
    public function segment(): BelongsTo
    {
        return $this->belongsTo(CustomerSegment::class, 'customer_segment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /**
     * @return HasMany<MarketingMessageRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(MarketingMessageRecipient::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channels' => 'array',
            'status' => MarketingMessageStatus::class,
            'recipients_count' => 'integer',
            'emails_count' => 'integer',
            'pushes_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
