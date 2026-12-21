<?php

namespace App\Support\WebsiteBuilder;

use App\Enums\ArticleType;

/**
 * The website builder's block library. Add a block here (schema + defaults) and add its storefront component in
 * `resources/js/components/website/blocks/` (registered in `blocks/index.ts`); validation, defaults, the settings
 * panel and server-side data resolution all derive from this definition.
 *
 * @phpstan-import-type FieldDefinition from BuilderField
 *
 * @phpstan-type BlockDefinition array{type: string, label: string, description: string, icon: string, fields: list<FieldDefinition>}
 */
class BlockRegistry
{
    /**
     * @return array<string, BlockDefinition>
     */
    public static function all(): array
    {
        return collect(self::definitions())->keyBy('type')->all();
    }

    /**
     * @return BlockDefinition|null
     */
    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return list<BlockDefinition>
     */
    private static function definitions(): array
    {
        $ratio = ['square' => 'Square', 'portrait' => 'Portrait (4:5)', 'landscape' => 'Landscape (4:3)', 'wide' => 'Wide (16:9)'];
        $columns = ['2' => '2 columns', '3' => '3 columns', '4' => '4 columns'];
        $width = ['narrow' => 'Narrow', 'normal' => 'Normal', 'wide' => 'Wide'];

        return [
            [
                'type' => 'hero',
                'label' => 'Hero banner',
                'description' => 'Large image or video banner with heading and buttons.',
                'icon' => 'image',
                'fields' => [
                    BuilderField::image('image', 'Background image'),
                    BuilderField::videoUrl('video_url', 'Background video (optional)'),
                    BuilderField::text('heading', 'Heading', 'Welcome'),
                    BuilderField::textarea('text', 'Text', 'A short introduction to what you do.'),
                    BuilderField::text('primary_label', 'Primary button label', 'Contact us'),
                    BuilderField::link('primary_url', 'Primary button link'),
                    BuilderField::text('secondary_label', 'Secondary button label'),
                    BuilderField::link('secondary_url', 'Secondary button link'),
                    BuilderField::select('height', 'Height', ['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large', 'full' => 'Full screen'], 'medium'),
                    BuilderField::select('alignment', 'Text alignment', ['start' => 'Start', 'center' => 'Center', 'end' => 'End'], 'center'),
                    BuilderField::number('overlay', 'Overlay darkness (%)', 35, 0, 90),
                ],
            ],
            [
                'type' => 'image_text',
                'label' => 'Image with text',
                'description' => 'Two columns: an image beside a heading, text and button.',
                'icon' => 'columns',
                'fields' => [
                    BuilderField::image('image', 'Image'),
                    BuilderField::select('image_position', 'Image position', ['start' => 'Start', 'end' => 'End'], 'start'),
                    BuilderField::select('image_ratio', 'Image shape', $ratio, 'landscape'),
                    BuilderField::select('image_width', 'Image width', ['40' => '40%', '50' => '50%', '60' => '60%'], '50'),
                    BuilderField::text('heading', 'Heading', 'Our story'),
                    BuilderField::richText('text', 'Text', '<p>Tell visitors about your craft.</p>'),
                    BuilderField::text('button_label', 'Button label'),
                    BuilderField::link('button_url', 'Button link'),
                ],
            ],
            [
                'type' => 'rich_text',
                'label' => 'Rich text',
                'description' => 'Heading and formatted text.',
                'icon' => 'text',
                'fields' => [
                    BuilderField::text('heading', 'Heading'),
                    BuilderField::richText('content', 'Content', '<p>Add your content here.</p>'),
                    BuilderField::select('width', 'Width', $width, 'normal'),
                    BuilderField::select('alignment', 'Alignment', ['start' => 'Start', 'center' => 'Center'], 'start'),
                ],
            ],
            [
                'type' => 'featured_articles',
                'label' => 'Featured articles',
                'description' => 'Latest or featured blog posts, tutorials and stories.',
                'icon' => 'newspaper',
                'fields' => [
                    BuilderField::text('heading', 'Heading', 'From the journal'),
                    BuilderField::select('source', 'Articles', ['latest' => 'Latest', 'featured' => 'Featured', 'category' => 'From a category', 'type' => 'By type', 'manual' => 'Pick articles'], 'latest'),
                    BuilderField::showIf(BuilderField::records('content_category_id', 'Category', 'content_category'), 'source', ['category']),
                    BuilderField::showIf(BuilderField::select('article_type', 'Type', collect(ArticleType::cases())->mapWithKeys(fn (ArticleType $type): array => [$type->value => $type->label()])->all(), ArticleType::Article->value), 'source', ['type']),
                    BuilderField::showIf(BuilderField::records('article_ids', 'Articles', 'articles', 12), 'source', ['manual']),
                    BuilderField::number('limit', 'Number of articles', 3, 1, 12),
                    BuilderField::select('columns', 'Columns', $columns, '3'),
                ],
            ],
            [
                'type' => 'gallery',
                'label' => 'Image gallery',
                'description' => 'A grid or slideshow of images with captions.',
                'icon' => 'images',
                'fields' => [
                    BuilderField::text('heading', 'Heading'),
                    BuilderField::select('style', 'Style', ['grid' => 'Grid', 'slideshow' => 'Slideshow'], 'grid'),
                    BuilderField::select('columns', 'Columns', $columns, '3'),
                    BuilderField::select('image_ratio', 'Image shape', $ratio, 'square'),
                    BuilderField::list('images', 'Images', [
                        BuilderField::image('image', 'Image'),
                        BuilderField::text('caption', 'Caption'),
                        BuilderField::link('url', 'Link'),
                    ], 24),
                ],
            ],
            [
                'type' => 'video',
                'label' => 'Video',
                'description' => 'Embedded YouTube or Vimeo video.',
                'icon' => 'video',
                'fields' => [
                    BuilderField::text('heading', 'Heading'),
                    BuilderField::videoUrl('url', 'Video link'),
                    BuilderField::textarea('caption', 'Caption'),
                    BuilderField::select('width', 'Width', $width, 'normal'),
                ],
            ],
            [
                'type' => 'cta',
                'label' => 'Call to action',
                'description' => 'A highlighted banner with a heading and button.',
                'icon' => 'megaphone',
                'fields' => [
                    BuilderField::text('heading', 'Heading', 'Custom orders welcome'),
                    BuilderField::textarea('text', 'Text', 'Tell us what you have in mind and we will make it.'),
                    BuilderField::text('button_label', 'Button label', 'Get in touch'),
                    BuilderField::link('button_url', 'Button link'),
                    BuilderField::select('style', 'Style', ['muted' => 'Subtle', 'primary' => 'Bold', 'image' => 'Background image'], 'muted'),
                    BuilderField::showIf(BuilderField::image('image', 'Background image'), 'style', ['image']),
                ],
            ],
            [
                'type' => 'faq',
                'label' => 'FAQ',
                'description' => 'Questions and answers in an accordion.',
                'icon' => 'help',
                'fields' => [
                    BuilderField::text('heading', 'Heading', 'Frequently asked questions'),
                    BuilderField::list('items', 'Questions', [
                        BuilderField::text('question', 'Question'),
                        BuilderField::textarea('answer', 'Answer'),
                    ], 30),
                ],
            ],
            [
                'type' => 'testimonials',
                'label' => 'Testimonials',
                'description' => 'Customer quotes.',
                'icon' => 'quote',
                'fields' => [
                    BuilderField::text('heading', 'Heading', 'What customers say'),
                    BuilderField::select('columns', 'Columns', $columns, '3'),
                    BuilderField::list('items', 'Testimonials', [
                        BuilderField::textarea('quote', 'Quote'),
                        BuilderField::text('author', 'Name', '', false),
                        BuilderField::text('role', 'Detail (e.g. location)'),
                        BuilderField::image('image', 'Photo'),
                    ], 12),
                ],
            ],
            [
                'type' => 'newsletter',
                'label' => 'Newsletter signup',
                'description' => 'Email signup for news and offers; addresses join the marketing list and can unsubscribe at any time.',
                'icon' => 'mail',
                'fields' => [
                    BuilderField::text('heading', 'Heading', 'Join our newsletter'),
                    BuilderField::textarea('text', 'Text', 'New collections, workshops and offers, straight to your inbox.'),
                    BuilderField::text('button_label', 'Button label', 'Subscribe'),
                    BuilderField::boolean('ask_name', 'Ask for a name', false),
                    BuilderField::select('style', 'Style', ['muted' => 'Subtle', 'primary' => 'Bold', 'plain' => 'Plain'], 'muted'),
                ],
            ],
            [
                'type' => 'spacer',
                'label' => 'Spacer / divider',
                'description' => 'Vertical space with an optional line.',
                'icon' => 'separator',
                'fields' => [
                    BuilderField::select('size', 'Size', ['sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large', 'xl' => 'Extra large'], 'md'),
                    BuilderField::boolean('divider', 'Show a line', false),
                ],
            ],
        ];
    }
}
