<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

class WebsiteBuilderPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.view') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'locale' => ['nullable', 'string', 'max:10'],
            'sample' => ['nullable', 'string', 'max:255'],
            'layout' => $this->isMethod('post') ? ['required', 'array'] : ['prohibited'],
        ];
    }
}
