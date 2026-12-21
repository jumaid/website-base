<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

class ContentImageStoreRequest extends FormRequest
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
            'image' => ['required', 'image', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:10240'],
            'alt' => ['nullable', 'string', 'max:255'],
        ];
    }
}
