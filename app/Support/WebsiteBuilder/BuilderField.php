<?php

namespace App\Support\WebsiteBuilder;

/**
 * Field definitions shared by builder blocks and template settings. A field schema drives server validation
 * ({@see LayoutNormalizer}) and the generated settings panel in the builder UI.
 *
 * @phpstan-type FieldDefinition array<string, mixed>
 */
class BuilderField
{
    public const array TYPES = [
        'text', 'textarea', 'richtext', 'link', 'image', 'video_url', 'select', 'number', 'boolean',
        'content_category', 'articles', 'list',
    ];

    /** Record pickers that hold one id (the others hold a list of ids). */
    public const array SINGLE_RECORD_TYPES = ['content_category'];

    public const array MULTI_RECORD_TYPES = ['articles'];

    /**
     * @return FieldDefinition
     */
    public static function text(string $key, string $label, string $default = '', bool $translatable = true, ?string $help = null): array
    {
        return self::make($key, $label, 'text', $default, $translatable, $help);
    }

    /**
     * @return FieldDefinition
     */
    public static function textarea(string $key, string $label, string $default = '', bool $translatable = true): array
    {
        return self::make($key, $label, 'textarea', $default, $translatable);
    }

    /**
     * @return FieldDefinition
     */
    public static function richText(string $key, string $label, string $default = ''): array
    {
        return self::make($key, $label, 'richtext', $default, true);
    }

    /**
     * @return FieldDefinition
     */
    public static function link(string $key, string $label, string $default = ''): array
    {
        return self::make($key, $label, 'link', $default, false, 'A storefront path such as /blog (or /dv/blog for another language), or a full https:// URL.');
    }

    /**
     * @return FieldDefinition
     */
    public static function image(string $key, string $label): array
    {
        return self::make($key, $label, 'image', null, false);
    }

    /**
     * @return FieldDefinition
     */
    public static function videoUrl(string $key, string $label): array
    {
        return self::make($key, $label, 'video_url', '', false, 'YouTube or Vimeo link.');
    }

    /**
     * @param  array<int|string, string>  $options  value => label
     * @return FieldDefinition
     */
    public static function select(string $key, string $label, array $options, string $default): array
    {
        return [
            ...self::make($key, $label, 'select', $default, false),
            'options' => collect($options)
                ->map(fn (string $optionLabel, string|int $value): array => ['value' => (string) $value, 'label' => $optionLabel])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return FieldDefinition
     */
    public static function number(string $key, string $label, int $default, int $min, int $max): array
    {
        return [...self::make($key, $label, 'number', $default, false), 'min' => $min, 'max' => $max];
    }

    /**
     * @return FieldDefinition
     */
    public static function boolean(string $key, string $label, bool $default = false): array
    {
        return self::make($key, $label, 'boolean', $default, false);
    }

    /**
     * Database-record pickers: content_category, articles.
     *
     * @return FieldDefinition
     */
    public static function records(string $key, string $label, string $type, int $max = 24): array
    {
        $default = in_array($type, self::SINGLE_RECORD_TYPES, true) ? null : [];

        return [...self::make($key, $label, $type, $default, false), 'max' => $max];
    }

    /**
     * Repeatable items (FAQ entries, testimonials, slides). Sub-fields may be translatable.
     *
     * @param  list<FieldDefinition>  $fields
     * @return FieldDefinition
     */
    public static function list(string $key, string $label, array $fields, int $max = 20): array
    {
        return [...self::make($key, $label, 'list', [], false), 'fields' => $fields, 'max' => $max];
    }

    /**
     * Shows the field only when another (non-translatable) field has one of the given values.
     *
     * @param  FieldDefinition  $field
     * @param  list<string>  $values
     * @return FieldDefinition
     */
    public static function showIf(array $field, string $otherField, array $values): array
    {
        return [...$field, 'show_if' => ['field' => $otherField, 'in' => $values]];
    }

    /**
     * @return FieldDefinition
     */
    private static function make(string $key, string $label, string $type, mixed $default, bool $translatable, ?string $help = null): array
    {
        return array_filter([
            'key' => $key,
            'label' => $label,
            'type' => $type,
            'translatable' => $translatable,
            'default' => $default,
            'help' => $help,
        ], fn ($value, string $name): bool => $name !== 'help' || $value !== null, ARRAY_FILTER_USE_BOTH);
    }
}
