<?php

namespace App\Services\Storefront;

use App\Models\Page;
use App\Models\StorefrontTemplate;
use Illuminate\Http\Request;

/**
 * Builder preview: renders a page or template with a (draft) layout using the same storefront components and data
 * as the live site, and re-resolves layouts sent from the editor for live updates.
 */
class StorefrontPreview
{
    /** Storefront Inertia component per template key. */
    public const array TEMPLATE_COMPONENTS = [
        'blog' => 'website/Articles/Index',
        'article' => 'website/Articles/Show',
    ];

    public function __construct(
        private readonly StorefrontLayoutRenderer $renderer,
        private readonly StorefrontTemplateData $data,
    ) {}

    /**
     * @param  array<string, mixed>  $layout
     * @return array{component: string, props: array<string, mixed>}
     */
    public function page(Request $request, Page|StorefrontTemplate $owner, array $layout, string $locale, ?string $sample): array
    {
        if ($owner instanceof Page) {
            return [
                'component' => $owner->isHomepage() ? 'website/Home' : 'website/PageShow',
                'props' => [
                    'pageItem' => $this->data->page($owner, $locale),
                    'sections' => $this->renderer->sections($layout, $locale),
                ],
            ];
        }

        $template = $this->renderer->template($owner->key, $layout, $locale);
        $sample = filled($sample) ? $sample : $this->data->sampleSlug($owner->key);

        $props = match ($owner->key) {
            'blog' => $this->data->blog($request, $template, $locale),
            'article' => $sample === null ? null : $this->data->article($sample, $template, $locale),
            default => null,
        };

        if ($props === null) {
            return [
                'component' => 'website/PreviewEmpty',
                'props' => ['templateKey' => $owner->key],
            ];
        }

        return [
            'component' => self::TEMPLATE_COMPONENTS[$owner->key],
            'props' => ['template' => $template, ...$props],
        ];
    }

    /**
     * Live-update payload for the preview iframe.
     *
     * @param  array<string, mixed>  $layout
     * @return array<string, mixed>
     */
    public function resolve(Page|StorefrontTemplate $owner, array $layout, string $locale): array
    {
        return $owner instanceof Page
            ? ['sections' => $this->renderer->sections($layout, $locale)]
            : ['template' => $this->renderer->template($owner->key, $layout, $locale)];
    }
}
