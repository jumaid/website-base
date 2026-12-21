<?php

namespace App\Support\WebsiteBuilder;

use App\Support\Locales;
use App\Support\RichText;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validates and normalises website-builder layouts against the block/template registries.
 *
 * Page layout (schema v1):
 *   { schema_version, sections: [{ id, type, settings: {…}, translations: { locale: {…} }, visibility: { hidden, desktop, mobile } }] }
 * Template layout (schema v1):
 *   { schema_version, settings: {…}, slots: [{ key, position, visible, settings: {…} }], sections_above: [...], sections_below: [...] }
 *
 * List fields keep their items (with ids) in `settings`; translatable item values live in
 * `translations[locale][listKey][itemId][field]`.
 *
 * @phpstan-import-type FieldDefinition from BuilderField
 */
class LayoutNormalizer
{
    public const int SCHEMA_VERSION = 1;

    public const int MAX_SECTIONS = 60;

    public const int MAX_TEMPLATE_SECTIONS = 20;

    private const string ID_PATTERN = '/^[A-Za-z0-9_-]{1,40}$/';

    /**
     * @return array{schema_version: int, sections: list<array<string, mixed>>}
     *
     * @throws ValidationException
     */
    public function page(mixed $input): array
    {
        $layout = is_array($input) ? $input : [];
        $sections = $this->listInput($layout['sections'] ?? []);

        $this->validate(['layout' => ['sections' => $sections]], $this->sectionsRules('layout.sections', $sections, self::MAX_SECTIONS));

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'sections' => $this->normalizeSections($sections),
        ];
    }

    /**
     * @return array{schema_version: int, settings: array<string, mixed>, slots: list<array<string, mixed>>, sections_above: list<array<string, mixed>>, sections_below: list<array<string, mixed>>}
     *
     * @throws ValidationException
     */
    public function template(string $key, mixed $input): array
    {
        $definition = TemplateRegistry::get($key) ?? throw ValidationException::withMessages(['layout' => __('Unknown template.')]);
        $layout = is_array($input) ? $input : [];

        $settings = is_array($layout['settings'] ?? null) ? $layout['settings'] : [];
        $slots = $this->listInput($layout['slots'] ?? []);
        $above = $this->listInput($layout['sections_above'] ?? []);
        $below = $this->listInput($layout['sections_below'] ?? []);

        $rules = [
            ...$this->fieldRules('layout.settings', $definition['settings']),
            'layout.slots' => ['array'],
            'layout.slots.*' => ['array'],
            'layout.slots.*.key' => ['required', 'string', Rule::in(array_column($definition['slots'], 'key'))],
            'layout.slots.*.position' => ['nullable', 'string', Rule::in(array_keys($definition['positions']))],
            'layout.slots.*.visible' => ['nullable', 'boolean'],
            'layout.slots.*.settings' => ['nullable', 'array'],
            ...$this->sectionsRules('layout.sections_above', $above, self::MAX_TEMPLATE_SECTIONS),
            ...$this->sectionsRules('layout.sections_below', $below, self::MAX_TEMPLATE_SECTIONS),
        ];

        foreach ($slots as $index => $slot) {
            $slotDefinition = collect($definition['slots'])->firstWhere('key', $slot['key'] ?? null);

            if ($slotDefinition !== null) {
                $rules = [...$rules, ...$this->fieldRules("layout.slots.{$index}.settings", $slotDefinition['fields'])];
            }
        }

        $this->validate([
            'layout' => ['settings' => $settings, 'slots' => $slots, 'sections_above' => $above, 'sections_below' => $below],
        ], $rules);

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'settings' => $this->normalizeValues($definition['settings'], $settings),
            'slots' => $this->normalizeSlots($definition, $slots),
            'sections_above' => $this->normalizeSections($above),
            'sections_below' => $this->normalizeSections($below),
        ];
    }

    /**
     * @return array{schema_version: int, sections: list<array<string, mixed>>}
     */
    public function defaultPageLayout(): array
    {
        return ['schema_version' => self::SCHEMA_VERSION, 'sections' => []];
    }

    /**
     * Starter homepage: hero, an introduction and the latest articles.
     *
     * @return array{schema_version: int, sections: list<array<string, mixed>>}
     */
    public function defaultHomeLayout(): array
    {
        return [
            'schema_version' => self::SCHEMA_VERSION,
            'sections' => array_map(
                fn (string $type): array => $this->newSection($type),
                ['hero', 'image_text', 'featured_articles'],
            ),
        ];
    }

    /**
     * CMS page without a layout: a single rich-text block built from the page body.
     *
     * @param  array<string, string|null>  $bodiesByLocale
     * @return array{schema_version: int, sections: list<array<string, mixed>>}
     */
    public function layoutFromBody(array $bodiesByLocale): array
    {
        $section = $this->newSection('rich_text');
        $section['id'] = 'body';
        $section['settings']['width'] = 'normal';
        $section['translations'] = collect($bodiesByLocale)
            ->filter(fn (?string $body): bool => filled($body))
            ->map(fn (?string $body): array => ['heading' => '', 'content' => RichText::sanitize($body) ?? ''])
            ->all();

        return ['schema_version' => self::SCHEMA_VERSION, 'sections' => [$section]];
    }

    /**
     * @return array{schema_version: int, settings: array<string, mixed>, slots: list<array<string, mixed>>, sections_above: list<array<string, mixed>>, sections_below: list<array<string, mixed>>}
     */
    public function defaultTemplate(string $key): array
    {
        return $this->template($key, []);
    }

    /**
     * A new section of the given block type with default settings and default-locale text.
     *
     * @return array<string, mixed>
     */
    public function newSection(string $type): array
    {
        $definition = BlockRegistry::get($type) ?? throw new \InvalidArgumentException("Unknown block type [{$type}].");
        $locale = Locales::defaultCode();

        $translatable = array_filter($definition['fields'], fn (array $field): bool => $field['translatable']);

        return [
            'id' => $this->newId(),
            'type' => $type,
            'settings' => $this->normalizeValues($definition['fields'], []),
            'translations' => $translatable === [] ? [] : [
                $locale => collect($translatable)->mapWithKeys(fn (array $field): array => [$field['key'] => $field['default']])->all(),
            ],
            'visibility' => ['hidden' => false, 'desktop' => true, 'mobile' => true],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rules
     *
     * @throws ValidationException
     */
    private function validate(array $data, array $rules): void
    {
        Validator::make($data, $rules, [
            'regex' => __('Enter a storefront path (starting with /) or a full https:// link.'),
        ])->validate();
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return array<string, mixed>
     */
    private function sectionsRules(string $prefix, array $sections, int $max): array
    {
        $rules = [
            $prefix => ['array', 'max:'.$max],
            "{$prefix}.*" => ['array'],
            "{$prefix}.*.id" => ['nullable', 'string', 'regex:'.self::ID_PATTERN],
            "{$prefix}.*.type" => ['required', 'string', Rule::in(BlockRegistry::types())],
            "{$prefix}.*.settings" => ['nullable', 'array'],
            "{$prefix}.*.translations" => ['nullable', 'array'],
            "{$prefix}.*.visibility" => ['nullable', 'array'],
            "{$prefix}.*.visibility.hidden" => ['nullable', 'boolean'],
            "{$prefix}.*.visibility.desktop" => ['nullable', 'boolean'],
            "{$prefix}.*.visibility.mobile" => ['nullable', 'boolean'],
        ];

        foreach ($sections as $index => $section) {
            $definition = BlockRegistry::get((string) ($section['type'] ?? ''));

            if ($definition === null) {
                continue;
            }

            $base = "{$prefix}.{$index}";
            $plain = array_values(array_filter($definition['fields'], fn (array $field): bool => ! $field['translatable']));
            $translatable = array_values(array_filter($definition['fields'], fn (array $field): bool => $field['translatable']));

            $rules = [
                ...$rules,
                ...$this->fieldRules("{$base}.settings", $plain),
                ...$this->fieldRules("{$base}.translations.*", $translatable),
            ];

            foreach ($plain as $field) {
                if ($field['type'] !== 'list') {
                    continue;
                }

                $listTranslatable = array_values(array_filter($field['fields'] ?? [], fn (array $subField): bool => $subField['translatable']));
                $rules["{$base}.translations.*.{$field['key']}"] = ['nullable', 'array'];
                $rules = [...$rules, ...$this->fieldRules("{$base}.translations.*.{$field['key']}.*", $listTranslatable)];
            }
        }

        return $rules;
    }

    /**
     * @param  list<FieldDefinition>  $fields
     * @return array<string, mixed>
     */
    private function fieldRules(string $prefix, array $fields): array
    {
        $rules = [];

        foreach ($fields as $field) {
            $path = "{$prefix}.{$field['key']}";

            switch ($field['type']) {
                case 'text':
                    $rules[$path] = ['nullable', 'string', 'max:255'];
                    break;
                case 'textarea':
                    $rules[$path] = ['nullable', 'string', 'max:5000'];
                    break;
                case 'richtext':
                    $rules[$path] = ['nullable', 'string', 'max:50000'];
                    break;
                case 'link':
                    $rules[$path] = ['nullable', 'string', 'max:2048', 'regex:/^(\/|#|https?:\/\/|mailto:|tel:)/i'];
                    break;
                case 'video_url':
                    $rules[$path] = ['nullable', 'url:http,https', 'max:2048'];
                    break;
                case 'image':
                    $rules[$path] = ['nullable', 'array'];
                    $rules["{$path}.url"] = ["required_with:{$path}", 'nullable', 'string', 'max:2048'];
                    $rules["{$path}.alt"] = ['nullable', 'string', 'max:255'];
                    $rules["{$path}.media_id"] = ['nullable', 'integer'];
                    break;
                case 'select':
                    $rules[$path] = ['nullable', 'string', Rule::in(array_column($field['options'] ?? [], 'value'))];
                    break;
                case 'number':
                    $rules[$path] = ['nullable', 'integer', 'min:'.($field['min'] ?? 0), 'max:'.($field['max'] ?? 1000)];
                    break;
                case 'boolean':
                    $rules[$path] = ['nullable', 'boolean'];
                    break;
                case 'content_category':
                    $rules[$path] = ['nullable', 'integer', 'min:1'];
                    break;
                case 'articles':
                    $rules[$path] = ['nullable', 'array', 'max:'.($field['max'] ?? 24)];
                    $rules["{$path}.*"] = ['integer', 'min:1'];
                    break;
                case 'list':
                    $plainSubFields = array_values(array_filter($field['fields'] ?? [], fn (array $subField): bool => ! $subField['translatable']));
                    $rules[$path] = ['nullable', 'array', 'max:'.($field['max'] ?? 20)];
                    $rules["{$path}.*"] = ['array'];
                    $rules["{$path}.*.id"] = ['nullable', 'string', 'regex:'.self::ID_PATTERN];
                    $rules = [...$rules, ...$this->fieldRules("{$path}.*", $plainSubFields)];
                    break;
            }
        }

        return $rules;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function normalizeSections(array $sections): array
    {
        $locales = $this->locales();
        $usedIds = [];
        $normalized = [];

        foreach ($sections as $section) {
            $definition = BlockRegistry::get((string) $section['type']);

            if ($definition === null) {
                continue;
            }

            $id = is_string($section['id'] ?? null) && preg_match(self::ID_PATTERN, $section['id']) === 1 && ! in_array($section['id'], $usedIds, true)
                ? $section['id']
                : $this->newId();
            $usedIds[] = $id;

            $plain = array_values(array_filter($definition['fields'], fn (array $field): bool => ! $field['translatable']));
            $translatable = array_values(array_filter($definition['fields'], fn (array $field): bool => $field['translatable']));
            $settings = $this->normalizeValues($plain, is_array($section['settings'] ?? null) ? $section['settings'] : []);
            $translationsInput = is_array($section['translations'] ?? null) ? $section['translations'] : [];

            $translations = [];

            foreach ($locales as $locale) {
                $values = is_array($translationsInput[$locale] ?? null) ? $translationsInput[$locale] : null;

                if ($values === null) {
                    continue;
                }

                $translations[$locale] = $this->normalizeValues($translatable, $values, onlyPresent: true);

                foreach ($plain as $field) {
                    if ($field['type'] === 'list') {
                        $translations[$locale][$field['key']] = $this->normalizeListTranslations($field, $settings[$field['key']], $values[$field['key']] ?? []);
                    }
                }
            }

            $visibility = is_array($section['visibility'] ?? null) ? $section['visibility'] : [];

            $normalized[] = [
                'id' => $id,
                'type' => $definition['type'],
                'settings' => $settings,
                'translations' => $translations,
                'visibility' => [
                    'hidden' => (bool) ($visibility['hidden'] ?? false),
                    'desktop' => (bool) ($visibility['desktop'] ?? true),
                    'mobile' => (bool) ($visibility['mobile'] ?? true),
                ],
            ];
        }

        return $normalized;
    }

    /**
     * @param  FieldDefinition  $field
     * @param  mixed  $items  Normalised list items (with ids).
     * @param  mixed  $input  Translations keyed by item id.
     * @return array<string, array<string, mixed>>
     */
    private function normalizeListTranslations(array $field, mixed $items, mixed $input): array
    {
        $subFields = array_values(array_filter($field['fields'] ?? [], fn (array $subField): bool => $subField['translatable']));
        $input = is_array($input) ? $input : [];
        $result = [];

        foreach (is_array($items) ? $items : [] as $item) {
            $values = $input[$item['id']] ?? null;

            if (is_array($values)) {
                $result[$item['id']] = $this->normalizeValues($subFields, $values, onlyPresent: true);
            }
        }

        return $result;
    }

    /**
     * @param  array{slots: list<array<string, mixed>>}  $definition
     * @param  list<array<string, mixed>>  $slots
     * @return list<array<string, mixed>>
     */
    private function normalizeSlots(array $definition, array $slots): array
    {
        $slotDefinitions = collect($definition['slots'])->keyBy('key');
        $seen = [];
        $normalized = [];

        $ordered = [
            ...$slots,
            ...collect($definition['slots'])->map(fn (array $slot): array => ['key' => $slot['key']])->all(),
        ];

        foreach ($ordered as $slot) {
            $key = (string) ($slot['key'] ?? '');
            $slotDefinition = $slotDefinitions->get($key);

            if ($slotDefinition === null || in_array($key, $seen, true)) {
                continue;
            }

            $seen[] = $key;
            $position = in_array($slot['position'] ?? null, $slotDefinition['positions'], true)
                ? (string) $slot['position']
                : $slotDefinition['positions'][0];

            $normalized[] = [
                'key' => $key,
                'position' => $position,
                'visible' => $slotDefinition['required'] || (bool) ($slot['visible'] ?? true),
                'settings' => $this->normalizeValues($slotDefinition['fields'], is_array($slot['settings'] ?? null) ? $slot['settings'] : []),
            ];
        }

        return $normalized;
    }

    /**
     * Casts validated values to their field types, fills defaults (unless `onlyPresent`) and drops unknown keys.
     *
     * @param  list<FieldDefinition>  $fields
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function normalizeValues(array $fields, array $values, bool $onlyPresent = false): array
    {
        $normalized = [];

        foreach ($fields as $field) {
            $key = $field['key'];

            if (! array_key_exists($key, $values)) {
                if (! $onlyPresent) {
                    $normalized[$key] = $field['default'];
                }

                continue;
            }

            $normalized[$key] = $this->castValue($field, $values[$key]);
        }

        return $normalized;
    }

    /**
     * @param  FieldDefinition  $field
     */
    private function castValue(array $field, mixed $value): mixed
    {
        return match ($field['type']) {
            'text', 'textarea', 'link', 'video_url' => is_scalar($value) ? trim((string) $value) : '',
            'richtext' => is_string($value) ? (RichText::sanitize($value) ?? '') : '',
            'select' => is_scalar($value) && $value !== '' ? (string) $value : $field['default'],
            'number' => is_numeric($value) ? (int) $value : $field['default'],
            'boolean' => (bool) $value,
            'image' => is_array($value) && filled($value['url'] ?? null)
                ? [
                    'url' => (string) $value['url'],
                    'alt' => is_string($value['alt'] ?? null) ? $value['alt'] : '',
                    'media_id' => isset($value['media_id']) && is_numeric($value['media_id']) ? (int) $value['media_id'] : null,
                ]
                : null,
            'content_category' => is_numeric($value) ? (int) $value : null,
            'articles' => is_array($value)
                ? array_values(array_unique(array_map('intval', array_filter($value, 'is_numeric'))))
                : [],
            'list' => $this->castList($field, $value),
            default => null,
        };
    }

    /**
     * @param  FieldDefinition  $field
     * @return list<array<string, mixed>>
     */
    private function castList(array $field, mixed $value): array
    {
        $plainSubFields = array_values(array_filter($field['fields'] ?? [], fn (array $subField): bool => ! $subField['translatable']));
        $usedIds = [];
        $items = [];

        foreach (is_array($value) ? array_values($value) : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $id = is_string($item['id'] ?? null) && preg_match(self::ID_PATTERN, $item['id']) === 1 && ! in_array($item['id'], $usedIds, true)
                ? $item['id']
                : $this->newId();
            $usedIds[] = $id;

            $items[] = ['id' => $id, ...$this->normalizeValues($plainSubFields, $item)];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function listInput(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    /**
     * @return list<string>
     */
    private function locales(): array
    {
        $codes = array_column(Locales::activeOptions(), 'code');

        return $codes === [] ? [Locales::defaultCode()] : $codes;
    }

    private function newId(): string
    {
        return Str::lower(Str::random(10));
    }
}
