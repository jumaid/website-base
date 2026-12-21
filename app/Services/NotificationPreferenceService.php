<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Support\NotificationTypeRegistry;
use Illuminate\Support\Collection;

/**
 * Reads and saves each user's notification choices (NTF-003): per type, whether they also get it by push and/or by
 * email. Missing choices fall back to the type's defaults in `NotificationTypeRegistry`; locked channels are always on.
 *
 * The "Offers and news" (promotions) choice is tied to the customer's marketing consent (opt-out basis): it is on
 * until the customer opts out, and saving it records the change in the consent log and on the newsletter list.
 */
class NotificationPreferenceService
{
    public function __construct(private readonly MarketingConsentService $consents) {}

    /** @var array<int, array<string, array<string, bool>>> */
    private array $choices = [];

    public function enabled(User $user, string $type, string $channel): bool
    {
        $definition = NotificationTypeRegistry::definition($type);

        if (! in_array($channel, $definition['channels'], true)) {
            return false;
        }

        if (in_array($channel, $definition['locked'], true)) {
            return true;
        }

        $choice = $this->choicesFor($user)[$type][$channel] ?? null;

        if ($type === NotificationTypeRegistry::CUSTOMER_PROMOTIONS) {
            return $this->hasMarketingConsent($user) && ($choice ?? true);
        }

        return $choice ?? in_array($channel, $definition['defaults'], true);
    }

    /**
     * Whether the user may receive the type at all: staff types need an active backend user with the type's
     * permission; customer types are open to every account.
     */
    public function canReceive(User $user, string $type): bool
    {
        $definition = NotificationTypeRegistry::definition($type);

        if ($definition['audience'] === NotificationTypeRegistry::AUDIENCE_CUSTOMER) {
            return true;
        }

        if (! $user->is_backend_user || ! $user->is_active) {
            return false;
        }

        return $definition['permission'] === null || $user->can($definition['permission']);
    }

    /**
     * The settings page rows for one audience: every type the user can receive, with each channel's state.
     *
     * @param  'staff'|'customer'  $audience
     * @return list<array{key: string, name: string, description: string, channels: array<string, array{available: bool, enabled: bool, locked: bool}>}>
     */
    public function settingsFor(User $user, string $audience): array
    {
        $rows = [];

        foreach (NotificationTypeRegistry::keysFor($audience) as $type) {
            if (! $this->canReceive($user, $type)) {
                continue;
            }

            $definition = NotificationTypeRegistry::definition($type);
            $channels = [];

            foreach (NotificationTypeRegistry::CHANNELS as $channel) {
                $channels[$channel] = [
                    'available' => in_array($channel, $definition['channels'], true),
                    'enabled' => $this->enabled($user, $type, $channel),
                    'locked' => in_array($channel, $definition['locked'], true),
                ];
            }

            $rows[] = [
                'key' => $type,
                'name' => $definition['name'],
                'description' => $definition['description'],
                'channels' => $channels,
            ];
        }

        return $rows;
    }

    /**
     * Save the user's choices for one audience. Types and channels that are not submitted count as switched off;
     * locked channels and types the user cannot receive are ignored.
     *
     * @param  'staff'|'customer'  $audience
     * @param  array<string, array<string, bool>>  $preferences  `[type => [channel => bool]]`
     */
    public function update(User $user, string $audience, array $preferences): void
    {
        foreach (NotificationTypeRegistry::keysFor($audience) as $type) {
            if (! $this->canReceive($user, $type)) {
                continue;
            }

            $definition = NotificationTypeRegistry::definition($type);

            foreach ($definition['channels'] as $channel) {
                if (in_array($channel, $definition['locked'], true)) {
                    continue;
                }

                NotificationPreference::query()->updateOrCreate(
                    ['user_id' => $user->id, 'type' => $type, 'channel' => $channel],
                    ['enabled' => (bool) ($preferences[$type][$channel] ?? false)],
                );
            }
        }

        unset($this->choices[$user->id]);

        if ($audience === NotificationTypeRegistry::AUDIENCE_CUSTOMER) {
            $promotions = $preferences[NotificationTypeRegistry::CUSTOMER_PROMOTIONS] ?? [];
            $this->syncMarketingConsent($user, in_array(true, array_map('boolval', $promotions), true));
        }
    }

    /**
     * Active backend users who can receive the staff type.
     *
     * @return Collection<int, User>
     */
    public function staffRecipients(string $type): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where('is_backend_user', true)
            ->get()
            ->filter(fn (User $user): bool => $this->canReceive($user, $type))
            ->values();
    }

    /**
     * Marketing is on an opt-out basis ({@see MarketingConsentService}): accounts without a customer profile or
     * without a recorded opt-out may receive it.
     */
    public function hasMarketingConsent(User $user): bool
    {
        $customer = $user->customer;

        return $customer === null || $this->consents->hasConsent($customer);
    }

    /**
     * @return array<string, array<string, bool>>
     */
    private function choicesFor(User $user): array
    {
        return $this->choices[$user->id] ??= NotificationPreference::query()
            ->where('user_id', $user->id)
            ->get()
            ->groupBy('type')
            ->map(fn (Collection $rows): array => $rows->mapWithKeys(fn (NotificationPreference $row): array => [$row->channel => $row->enabled])->all())
            ->all();
    }

    private function syncMarketingConsent(User $user, bool $given): void
    {
        $customer = $user->customer
            ?? Customer::query()->create(['user_id' => $user->id, 'type' => 'individual', 'name' => $user->name, 'email' => $user->email]);

        $this->consents->setCustomerConsent($customer, $given, MarketingConsentService::SOURCE_NOTIFICATION_SETTINGS);

        $user->unsetRelation('customer');
    }
}
