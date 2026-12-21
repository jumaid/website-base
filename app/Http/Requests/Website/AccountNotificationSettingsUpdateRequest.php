<?php

namespace App\Http\Requests\Website;

use App\Concerns\NotificationPreferenceRules;
use App\Support\NotificationTypeRegistry;
use Illuminate\Foundation\Http\FormRequest;

class AccountNotificationSettingsUpdateRequest extends FormRequest
{
    use NotificationPreferenceRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->notificationPreferenceRules(NotificationTypeRegistry::AUDIENCE_CUSTOMER);
    }
}
