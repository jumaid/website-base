<?php

namespace App\Http\Requests\Management;

use App\Support\Locales;
use App\Support\RichText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Subject and body of a transactional email per language (§3.6). The default-language copy is required; other
 * languages fall back to it when left empty.
 */
class EmailTemplateUpdateRequest extends FormRequest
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
            'is_enabled' => ['required', 'boolean'],
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', 'max:10', 'distinct'],
            'translations.*.subject' => ['nullable', 'string', 'max:255'],
            'translations.*.body' => ['nullable', 'string', 'max:65000'],
        ];
    }

    /**
     * Validated translation rows with the body sanitised.
     *
     * @return list<array{locale: string, subject: string|null, body: string|null}>
     */
    public function translationRows(): array
    {
        return array_values($this->collect('translations')
            ->filter(fn (mixed $row): bool => is_array($row))
            ->map(fn (array $row): array => [
                'locale' => (string) $row['locale'],
                'subject' => filled($row['subject'] ?? null) ? trim((string) $row['subject']) : null,
                'body' => RichText::sanitize(is_string($row['body'] ?? null) ? $row['body'] : null),
            ])
            ->all());
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $defaultLocale = Locales::defaultCode();
                $translations = $this->collect('translations');
                $index = $translations->search(fn (mixed $row): bool => is_array($row) && ($row['locale'] ?? null) === $defaultLocale);
                $default = $index === false ? null : $translations->get($index);

                foreach (['subject', 'body'] as $field) {
                    if (! is_array($default) || blank($default[$field] ?? null)) {
                        $validator->errors()->add(
                            $index === false ? $field : "translations.{$index}.{$field}",
                            __('The :field is required in the default language.', ['field' => $field]),
                        );
                    }
                }

                foreach ($translations as $i => $row) {
                    if (is_array($row) && filled($row['body'] ?? null) && blank($row['subject'] ?? null)) {
                        $validator->errors()->add("translations.{$i}.subject", __('Add a subject for this language, or clear its body.'));
                    }
                }
            },
        ];
    }
}
