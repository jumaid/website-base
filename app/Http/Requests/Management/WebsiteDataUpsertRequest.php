<?php

namespace App\Http\Requests\Management;

use App\Models\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

class WebsiteDataUpsertRequest extends FormRequest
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
            'canonical_url' => ['nullable', 'string', 'max:2048'],
            'social_image_url' => ['nullable', 'string', 'max:2048'],
            'robots_noindex' => ['required', 'boolean'],
            'robots_nofollow' => ['required', 'boolean'],
            'is_published' => ['required', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'back_url' => ['nullable', 'string', 'max:2048'],

            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', 'max:10', 'distinct'],
            'translations.*.page_title' => ['nullable', 'string', 'max:255'],
            'translations.*.meta_title' => ['nullable', 'string', 'max:255'],
            'translations.*.meta_description' => ['nullable', 'string', 'max:1000'],
            'translations.*.og_title' => ['nullable', 'string', 'max:255'],
            'translations.*.og_description' => ['nullable', 'string', 'max:1000'],
            'translations.*.excerpt' => ['nullable', 'string', 'max:4000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $translationsInput = $this->input('translations', []);
            /** @var array<int, mixed> $translationsArray */
            $translationsArray = is_array($translationsInput) ? $translationsInput : [];

            /** @var Collection<int, mixed> $translations */
            $translations = collect($translationsArray);
            $defaultLocale = $this->resolveDefaultLocale();

            $defaultIndex = $translations->search(
                fn ($translation): bool => is_array($translation) && ($translation['locale'] ?? null) === $defaultLocale,
            );

            if ($defaultIndex === false) {
                $validator->errors()->add('translations', __('Add an English/default website translation.'));

                return;
            }

            $defaultTranslation = $translations->get($defaultIndex);

            if (! is_array($defaultTranslation) || blank($defaultTranslation['page_title'] ?? null)) {
                $validator->errors()->add(
                    "translations.{$defaultIndex}.page_title",
                    __('Enter page title for English/default language.'),
                );
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $translationsInput = $this->input('translations', []);
        /** @var array<int, mixed> $translationsArray */
        $translationsArray = is_array($translationsInput) ? $translationsInput : [];

        /** @var Collection<int, mixed> $translations */
        $translations = collect($translationsArray)
            ->filter(fn ($translation): bool => is_array($translation) && filled($translation['locale'] ?? null))
            ->map(function (array $translation): array {
                return [
                    'locale' => (string) $translation['locale'],
                    'page_title' => blank($translation['page_title'] ?? null) ? null : (string) $translation['page_title'],
                    'meta_title' => blank($translation['meta_title'] ?? null) ? null : (string) $translation['meta_title'],
                    'meta_description' => blank($translation['meta_description'] ?? null) ? null : (string) $translation['meta_description'],
                    'og_title' => blank($translation['og_title'] ?? null) ? null : (string) $translation['og_title'],
                    'og_description' => blank($translation['og_description'] ?? null) ? null : (string) $translation['og_description'],
                    'excerpt' => blank($translation['excerpt'] ?? null) ? null : (string) $translation['excerpt'],
                ];
            })
            ->values();

        $this->merge([
            'canonical_url' => blank($this->input('canonical_url')) ? null : trim((string) $this->input('canonical_url')),
            'social_image_url' => blank($this->input('social_image_url')) ? null : trim((string) $this->input('social_image_url')),
            'robots_noindex' => $this->boolean('robots_noindex'),
            'robots_nofollow' => $this->boolean('robots_nofollow'),
            'is_published' => $this->boolean('is_published'),
            'published_at' => blank($this->input('published_at')) ? null : $this->input('published_at'),
            'translations' => $translations->all(),
        ]);
    }

    private function resolveDefaultLocale(): string
    {
        return Language::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->value('code')
            ?? Language::query()->where('is_active', true)->orderBy('name')->value('code')
            ?? 'en';
    }
}
