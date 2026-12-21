<?php

namespace Database\Factories;

use App\Models\NotificationPreference;
use App\Models\User;
use App\Support\NotificationTypeRegistry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationPreference>
 */
class NotificationPreferenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => NotificationTypeRegistry::STAFF_JOB_FAILED,
            'channel' => NotificationTypeRegistry::CHANNEL_PUSH,
            'enabled' => true,
        ];
    }
}
