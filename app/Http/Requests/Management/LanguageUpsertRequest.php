<?php

namespace App\Http\Requests\Management;

use App\Models\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LanguageUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $languageRouteValue = $this->route('language');
        $languageId = $languageRouteValue instanceof Language ? $languageRouteValue->id : null;

        return [
            'code' => [
                'required',
                'string',
                'min:2',
                'max:10',
                'regex:/^[a-z]{2,3}([_-][A-Z]{2})?$/',
                Rule::unique(Language::class, 'code')->ignore($languageId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'native_name' => ['required', 'string', 'max:255'],
            'is_rtl' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
