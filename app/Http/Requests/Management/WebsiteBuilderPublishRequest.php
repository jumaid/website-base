<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Publishing builder layouts reuses the CMS approval right (`cms.approve`).
 */
class WebsiteBuilderPublishRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('cms.update') && $user->can('cms.approve');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'layout' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
