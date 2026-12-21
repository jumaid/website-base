<?php

namespace App\Enums;

/**
 * Whether an address is on the email marketing list (MKT-006). Unsubscribing is always honoured (MKT-008, BR-019).
 */
enum NewsletterSubscriberStatus: string
{
    case Subscribed = 'subscribed';
    case Unsubscribed = 'unsubscribed';

    public function label(): string
    {
        return match ($this) {
            self::Subscribed => 'Subscribed',
            self::Unsubscribed => 'Unsubscribed',
        };
    }

    /** Badge tone used by `WorkflowStatusBadge.vue`. */
    public function tone(): string
    {
        return match ($this) {
            self::Subscribed => 'default',
            self::Unsubscribed => 'outline',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $status): array => ['value' => $status->value, 'label' => $status->label()], self::cases());
    }
}
