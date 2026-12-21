<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

class MediaAssetStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.create') || $user->can('cms.update'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:20'],
            'images.*' => ['required', 'image', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:10240'],
            'alt' => ['nullable', 'string', 'max:255'],
        ];
    }
}
