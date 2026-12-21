<?php

namespace App\Http\Requests\Management;

use App\Models\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TranslateContentRequest extends FormRequest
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
        $activeLocale = Rule::exists(Language::class, 'code')->where('is_active', true);

        return [
            'source_locale' => ['required', 'string', 'max:10', $activeLocale],
            'target_locale' => ['required', 'string', 'max:10', 'different:source_locale', $activeLocale],
            'fields' => ['required', 'array', 'min:1', 'max:100'],
            'fields.*' => ['nullable', 'string', 'max:30000'],
        ];
    }
}
