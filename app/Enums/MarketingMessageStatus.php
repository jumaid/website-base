<?php

namespace App\Enums;

/**
 * Delivery state of a promotional message (MKT-008): queued when staff press Send, sending while the background job
 * works through the audience, sent once every recipient has been handled, failed if the job gave up.
 */
enum MarketingMessageStatus: string
{
    case Queued = 'queued';
    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Badge tone used by `WorkflowStatusBadge.vue`. */
    public function tone(): string
    {
        return match ($this) {
            self::Queued, self::Sending => 'secondary',
            self::Sent => 'default',
            self::Failed => 'destructive',
        };
    }
}
