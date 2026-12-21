<?php

namespace App\Concerns;

use App\Support\NotificationTypeRegistry;

/**
 * Validation for the notification settings forms (admin profile and storefront account): `preferences[type][channel]`
 * booleans for the audience's types. Unknown types and channels are rejected.
 */
trait NotificationPreferenceRules
{
    /**
     * @param  'staff'|'customer'  $audience
     * @return array<string, array<int, mixed>>
     */
    protected function notificationPreferenceRules(string $audience): array
    {
        $rules = ['preferences' => ['present', 'array:'.implode(',', NotificationTypeRegistry::keysFor($audience))]];

        foreach (NotificationTypeRegistry::keysFor($audience) as $type) {
            $rules["preferences.{$type}"] = ['sometimes', 'array:'.implode(',', NotificationTypeRegistry::CHANNELS)];

            foreach (NotificationTypeRegistry::CHANNELS as $channel) {
                $rules["preferences.{$type}.{$channel}"] = ['sometimes', 'boolean'];
            }
        }

        return $rules;
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public function preferences(): array
    {
        /** @var array<string, array<string, mixed>> $preferences */
        $preferences = $this->validated('preferences', []);

        return array_map(fn (array $channels): array => array_map(fn (mixed $value): bool => filter_var($value, FILTER_VALIDATE_BOOL), $channels), $preferences);
    }
}
