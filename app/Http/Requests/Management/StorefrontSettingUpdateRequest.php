<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

class StorefrontSettingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.manage') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'announcement_enabled' => ['required', 'boolean'],
            'logo_url' => ['nullable', 'string', 'max:2048', 'regex:/^(\/|https?:\/\/)/i'],
            'header_sticky' => ['sometimes', 'boolean'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
            'instagram_url' => ['nullable', 'url:https', 'max:2048'],
            'facebook_url' => ['nullable', 'url:https', 'max:2048'],
            'tiktok_url' => ['nullable', 'url:https', 'max:2048'],

            'translations' => ['nullable', 'array'],
            'translations.*.locale' => ['required_with:translations', 'string', 'max:10', 'distinct'],
            'translations.*.announcement_text' => ['nullable', 'string', 'max:255'],
            'translations.*.footer_about' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
