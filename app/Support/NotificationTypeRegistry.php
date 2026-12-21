<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Every notification the system sends (NTF-001…005): one entry per type with its audience, who may receive it, the
 * channels users can choose between and the defaults used until they save their preferences.
 *
 * Staff notifications always land in the in-app notification centre; users choose whether they *also* get them by
 * push and/or email. Customer notifications go by push and/or email only. A *locked* channel is always on (for
 * example emails that carry payment instructions) and shows as a disabled switch.
 *
 * Add a new type here, then send it with `NotificationService` from the domain service where the event happens.
 */
class NotificationTypeRegistry
{
    public const string CHANNEL_PUSH = 'push';

    public const string CHANNEL_MAIL = 'mail';

    /** @var list<string> */
    public const array CHANNELS = [self::CHANNEL_PUSH, self::CHANNEL_MAIL];

    public const string AUDIENCE_STAFF = 'staff';

    public const string AUDIENCE_CUSTOMER = 'customer';

    public const string STAFF_JOB_FAILED = 'staff_job_failed';

    public const string CUSTOMER_PROMOTIONS = 'customer_promotions';

    /**
     * @return array<string, array{name: string, description: string, audience: 'staff'|'customer', permission: string|null, channels: list<string>, defaults: list<string>, locked: list<string>}>
     */
    public static function all(): array
    {
        $both = self::CHANNELS;

        return [
            self::STAFF_JOB_FAILED => [
                'name' => 'Background job failed',
                'description' => 'A queued job (an email, a push notification, …) failed after all its retries.',
                'audience' => self::AUDIENCE_STAFF,
                'permission' => 'audit.view',
                'channels' => $both,
                'defaults' => [self::CHANNEL_MAIL],
                'locked' => [],
            ],
            self::CUSTOMER_PROMOTIONS => [
                'name' => 'Offers and news',
                'description' => 'Offers and promotions. Turning both off opts you out of marketing.',
                'audience' => self::AUDIENCE_CUSTOMER,
                'permission' => null,
                'channels' => $both,
                'defaults' => $both,
                'locked' => [],
            ],
        ];
    }

    /**
     * @return array{name: string, description: string, audience: 'staff'|'customer', permission: string|null, channels: list<string>, defaults: list<string>, locked: list<string>}
     */
    public static function definition(string $type): array
    {
        return self::all()[$type] ?? throw new InvalidArgumentException("Unknown notification type [{$type}].");
    }

    /**
     * @return list<string>
     */
    public static function keysFor(string $audience): array
    {
        return array_keys(array_filter(self::all(), fn (array $definition): bool => $definition['audience'] === $audience));
    }
}
