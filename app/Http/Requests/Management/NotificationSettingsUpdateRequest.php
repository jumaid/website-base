<?php

namespace App\Http\Requests\Management;

use App\Concerns\NotificationPreferenceRules;
use App\Support\NotificationTypeRegistry;
use Illuminate\Foundation\Http\FormRequest;

class NotificationSettingsUpdateRequest extends FormRequest
{
    use NotificationPreferenceRules;

    /** Every backend user manages their own notification settings; types they cannot receive are ignored on save. */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->notificationPreferenceRules(NotificationTypeRegistry::AUDIENCE_STAFF);
    }
}
