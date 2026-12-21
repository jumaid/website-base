<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

class MediaAssetUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.update') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'alt' => ['nullable', 'string', 'max:255'],
        ];
    }
}
