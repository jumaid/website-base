<?php

namespace App\Support\WebsiteBuilder;

/**
 * Fixed-slot storefront templates. Each template has layout settings and a fixed set of slots that staff can
 * reorder, move between the allowed positions and (when optional) hide. Slots cannot be added or deleted.
 * Free-form blocks can be added above and below the fixed area.
 *
 * @phpstan-import-type FieldDefinition from BuilderField
 *
 * @phpstan-type SlotDefinition array{key: string, label: string, positions: list<string>, required: bool, fields: list<FieldDefinition>}
 * @phpstan-type TemplateDefinition array{key: string, label: string, description: string, positions: array<string, string>, settings: list<FieldDefinition>, slots: list<SlotDefinition>}
 */
class TemplateRegistry
{
    /**
     * @return array<string, TemplateDefinition>
     */
    public static function all(): array
    {
        return collect(self::definitions())->keyBy('key')->all();
    }

    /**
     * @return TemplateDefinition|null
     */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return list<TemplateDefinition>
     */
    private static function definitions(): array
    {
        $ratio = ['square' => 'Square', 'portrait' => 'Portrait (4:5)', 'landscape' => 'Landscape (4:3)', 'auto' => 'Original'];
        $columns = ['2' => '2 columns', '3' => '3 columns', '4' => '4 columns'];

        return [
            [
                'key' => 'blog',
                'label' => 'Blog listing',
                'description' => 'Layout for the blog / articles listing.',
                'positions' => ['top' => 'Top', 'sidebar' => 'Sidebar', 'main' => 'Main column'],
                'settings' => [
                    BuilderField::select('style', 'Style', ['grid' => 'Grid', 'list' => 'List'], 'grid'),
                    BuilderField::select('columns', 'Columns', $columns, '3'),
                    BuilderField::select('image_ratio', 'Image shape', $ratio, 'landscape'),
                    BuilderField::number('per_page', 'Articles per page', 12, 3, 48),
                ],
                'slots' => [
                    self::slot('header', 'Header', ['top', 'main'], true),
                    self::slot('featured', 'Featured article', ['top', 'main']),
                    self::slot('filters', 'Filters', ['sidebar', 'top', 'main']),
                    self::slot('article_grid', 'Article grid', ['main'], true),
                ],
            ],
            [
                'key' => 'article',
                'label' => 'Article page',
                'description' => 'Layout shared by every article, tutorial and story.',
                'positions' => ['top' => 'Top (full width)', 'main' => 'Content column', 'bottom' => 'Bottom (full width)'],
                'settings' => [
                    BuilderField::select('content_width', 'Content width', ['narrow' => 'Narrow', 'normal' => 'Normal', 'wide' => 'Wide'], 'narrow'),
                    BuilderField::select('image_ratio', 'Featured image shape', ['wide' => 'Wide (16:9)', 'landscape' => 'Landscape (4:3)', 'auto' => 'Original'], 'wide'),
                ],
                'slots' => [
                    self::slot('featured_image', 'Featured image', ['top', 'main']),
                    self::slot('header', 'Title & meta', ['top', 'main'], true),
                    self::slot('video', 'Video', ['main', 'top']),
                    self::slot('body', 'Body', ['main'], true),
                    self::slot('gallery', 'Image gallery', ['main', 'bottom']),
                    self::slot('tags', 'Tags', ['main']),
                    self::slot('related_articles', 'Related articles', ['bottom'], false, [
                        BuilderField::number('limit', 'Number of articles', 3, 1, 6),
                    ]),
                ],
            ],
        ];
    }

    /**
     * @param  list<string>  $positions  Allowed positions; the first is the default.
     * @param  list<FieldDefinition>  $fields
     * @return SlotDefinition
     */
    private static function slot(string $key, string $label, array $positions, bool $required = false, array $fields = []): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'positions' => $positions,
            'required' => $required,
            'fields' => $fields,
        ];
    }
}
