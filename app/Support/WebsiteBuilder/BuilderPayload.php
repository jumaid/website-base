<?php

namespace App\Support\WebsiteBuilder;

use App\Models\Article;
use App\Models\ContentCategory;
use App\Models\ContentVersion;
use App\Models\Page;
use App\Models\StorefrontTemplate;
use App\Models\User;
use App\Services\Storefront\StorefrontTemplateData;
use App\Services\WebsiteBuilderService;
use App\Support\CmsContentPayload;
use App\Support\DateValueFormatter;
use App\Support\Locales;
use App\Support\StorefrontUrl;

/**
 * Inertia props for the website-builder editor.
 */
class BuilderPayload
{
    public function __construct(
        private readonly WebsiteBuilderService $builder,
        private readonly LayoutNormalizer $normalizer,
        private readonly StorefrontTemplateData $templateData,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function editor(Page|StorefrontTemplate $owner, ?User $user): array
    {
        $isTemplate = $owner instanceof StorefrontTemplate;
        $targetType = $isTemplate ? 'template' : 'page';
        $targetId = $isTemplate ? $owner->key : (string) $owner->id;
        $defaultLocale = Locales::defaultCode();
        $definition = $isTemplate ? TemplateRegistry::get($owner->key) : null;

        return [
            'target' => [
                'type' => $targetType,
                'id' => $targetId,
                'title' => $isTemplate ? ($definition['label'] ?? $owner->key) : $owner->title,
                'description' => $isTemplate ? ($definition['description'] ?? '') : ($owner->isHomepage() ? 'Homepage' : '/'.$owner->slug),
                'is_homepage' => ! $isTemplate && $owner->isHomepage(),
                'page_status' => $isTemplate ? null : $owner->status->label(),
                'page_is_public' => $isTemplate || $owner->status->value === 'published',
                'view_url' => $this->publicUrl($owner, $defaultLocale),
                'page_id' => $isTemplate ? null : $owner->id,
            ],
            'layout' => $this->builder->editableLayout($owner),
            'publishing' => [
                'has_published' => $owner->published_layout !== null,
                'has_unpublished_changes' => $owner->draft_layout !== null && $owner->draft_layout !== $owner->published_layout,
                'published_at' => DateValueFormatter::toIso8601String($owner->layout_published_at),
                'scheduled_at' => DateValueFormatter::toIso8601String($owner->layout_publish_at),
            ],
            'blocks' => array_values(BlockRegistry::all()),
            'block_templates' => collect(BlockRegistry::types())
                ->mapWithKeys(fn (string $type): array => [$type => $this->normalizer->newSection($type)])
                ->all(),
            'template' => $definition,
            'options' => $this->recordOptions(),
            'versions' => $owner->versions()
                ->where('status', WebsiteBuilderService::VERSION_STATUS)
                ->with('actor:id,name')
                ->latest('version_number')
                ->limit(30)
                ->get()
                ->map(fn (ContentVersion $version): array => [
                    'id' => $version->id,
                    'version_number' => $version->version_number,
                    'notes' => $version->change_notes,
                    'actor' => $version->actor?->name,
                    'created_at' => DateValueFormatter::toIso8601String($version->created_at),
                ])
                ->values()
                ->all(),
            'preview' => [
                'samples' => $isTemplate ? $this->templateData->sampleOptions($owner->key) : [],
                'default_sample' => $isTemplate ? $this->templateData->sampleSlug($owner->key) : null,
            ],
            'global_settings' => CmsContentPayload::storefrontSettings(),
            'permissions' => [
                'can_update' => $user?->can('cms.update') ?? false,
                'can_approve' => $user?->can('cms.approve') ?? false,
                'can_manage_settings' => $user?->can('cms.manage') ?? false,
            ],
            ...CmsContentPayload::formProps(),
        ];
    }

    /**
     * Template list for the "Templates" screen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function templates(): array
    {
        $stored = StorefrontTemplate::query()->get()->keyBy('key');

        return collect(TemplateRegistry::all())
            ->map(function (array $definition) use ($stored): array {
                /** @var StorefrontTemplate|null $template */
                $template = $stored->get($definition['key']);

                return [
                    'key' => $definition['key'],
                    'label' => $definition['label'],
                    'description' => $definition['description'],
                    'slot_count' => count($definition['slots']),
                    'is_customised' => $template?->published_layout !== null,
                    'has_unpublished_changes' => $template !== null && $template->hasUnpublishedLayoutChanges(),
                    'published_at' => DateValueFormatter::toIso8601String($template?->layout_published_at),
                    'scheduled_at' => DateValueFormatter::toIso8601String($template?->layout_publish_at),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Option lists for record pickers in block settings.
     *
     * @return array<string, array<int, array{value: int, label: string}>>
     */
    private function recordOptions(): array
    {
        $options = fn ($rows, string $label): array => $rows
            ->map(fn ($row): array => ['value' => (int) $row->id, 'label' => (string) $row->{$label}])
            ->values()
            ->all();

        return [
            'content_category' => $options(ContentCategory::query()->orderBy('name')->get(['id', 'name']), 'name'),
            'article' => $options(Article::query()->publiclyVisible()->latest('published_at')->limit(500)->get(['id', 'title']), 'title'),
        ];
    }

    private function publicUrl(Page|StorefrontTemplate $owner, string $locale): ?string
    {
        if ($owner instanceof Page) {
            return $owner->isHomepage()
                ? StorefrontUrl::route('website.home', ['locale' => $locale])
                : StorefrontUrl::route('website.pages.show', ['locale' => $locale, 'slug' => $owner->slug]);
        }

        return match ($owner->key) {
            'blog' => StorefrontUrl::route('website.articles.index', ['locale' => $locale]),
            'article' => ($slug = $this->templateData->sampleSlug('article')) === null ? null : StorefrontUrl::route('website.articles.show', ['locale' => $locale, 'slug' => $slug]),
            default => null,
        };
    }
}
