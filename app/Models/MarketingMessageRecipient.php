<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Who a promotional message went to and by which channel: the evidence for MKT-008, and what keeps a retried send
 * from reaching anyone twice. Written only by the send job.
 *
 * @property bool $emailed
 * @property bool $pushed
 */
#[Fillable([
    'marketing_message_id',
    'customer_id',
    'newsletter_subscriber_id',
    'email',
    'emailed',
    'pushed',
])]
class MarketingMessageRecipient extends Model
{
    use Auditable;

    /**
     * @return BelongsTo<MarketingMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(MarketingMessage::class, 'marketing_message_id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'emailed' => 'boolean',
            'pushed' => 'boolean',
        ];
    }
}
