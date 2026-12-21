<?php

namespace App\Http\Requests\Management;

use App\Models\ContentCategory;
use App\Models\ContentTag;
use App\Support\Locales;
use App\Support\SlugGenerator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create/update for content categories and tags (`{taxonomy}` = categories|tags).
 */
class ContentTaxonomyUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return $this->user()?->can('cms.create') ?? false;
        }

        return $this->user()?->can('cms.update') ?? false;
    }

    /**
     * @return class-string<ContentCategory|ContentTag>
     */
    public function modelClass(): string
    {
        return $this->route('taxonomy') === 'tags' ? ContentTag::class : ContentCategory::class;
    }

    public function hasDescription(): bool
    {
        return $this->modelClass() === ContentCategory::class;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $recordId = $this->route('record');

        return [
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique($this->modelClass(), 'slug')->ignore(is_numeric($recordId) ? (int) $recordId : null),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'translations' => ['nullable', 'array'],
            'translations.*.locale' => ['required_with:translations', 'string', 'max:10', 'distinct'],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (blank($this->input('name'))) {
                $validator->errors()->add('name', __('Enter the name for the English/default language.'));
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $translationsInput = $this->input('translations', []);
        $translations = collect(is_array($translationsInput) ? $translationsInput : []);
        $defaultLocale = Locales::defaultCode();

        $defaultTranslation = $translations->first(
            fn ($translation): bool => is_array($translation) && ($translation['locale'] ?? null) === $defaultLocale,
        );

        $name = is_array($defaultTranslation) && filled($defaultTranslation['name'] ?? null)
            ? (string) $defaultTranslation['name']
            : $this->string('name')->trim()->value();

        $description = is_array($defaultTranslation) && array_key_exists('description', $defaultTranslation)
            ? $defaultTranslation['description']
            : $this->input('description');

        if (! is_array($defaultTranslation) && $name !== '') {
            $translations->push(['locale' => $defaultLocale, 'name' => $name, 'description' => $description]);
        }

        $recordId = $this->route('record');
        $requestedSlug = trim((string) $this->input('slug', ''));

        $this->merge([
            'name' => $name,
            'description' => blank($description) ? null : (string) $description,
            'slug' => SlugGenerator::unique(
                $requestedSlug !== '' ? $requestedSlug : $name,
                $this->modelClass(),
                'slug',
                is_numeric($recordId) ? (int) $recordId : null,
            ),
            'translations' => $translations->values()->all(),
        ]);
    }
}
