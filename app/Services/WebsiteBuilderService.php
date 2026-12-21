<?php

namespace App\Services;

use App\Models\ContentVersion;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\StorefrontTemplate;
use App\Models\User;
use App\Support\Locales;
use App\Support\WebsiteBuilder\LayoutNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Draft → publish workflow for website-builder layouts (pages and storefront templates): saving drafts,
 * publishing (immediately or scheduled via `cms:publish-scheduled`), discarding drafts and restoring
 * earlier published versions from `content_versions` snapshots.
 */
class WebsiteBuilderService
{
    public const string VERSION_STATUS = 'layout';

    public function __construct(private readonly LayoutNormalizer $normalizer) {}

    /**
     * Validates and normalises an incoming layout for the owner.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function normalize(Page|StorefrontTemplate $owner, mixed $layout): array
    {
        return $owner instanceof StorefrontTemplate
            ? $this->normalizer->template($owner->key, $layout)
            : $this->normalizer->page($layout);
    }

    /**
     * The layout the builder edits: the draft, else the published layout, else the default.
     *
     * @return array<string, mixed>
     */
    public function editableLayout(Page|StorefrontTemplate $owner): array
    {
        return $this->tolerantNormalize($owner, $owner->draft_layout ?? $owner->published_layout) ?? $this->defaultLayout($owner);
    }

    /**
     * The layout visitors see.
     *
     * @return array<string, mixed>
     */
    public function publishedLayout(Page|StorefrontTemplate $owner): array
    {
        return $owner->published_layout ?? $this->defaultLayout($owner);
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultLayout(Page|StorefrontTemplate $owner): array
    {
        if ($owner instanceof StorefrontTemplate) {
            return $this->normalizer->defaultTemplate($owner->key);
        }

        if ($owner->isHomepage()) {
            return $this->normalizer->defaultHomeLayout();
        }

        $owner->loadMissing('translations');

        $bodies = $owner->translations
            ->mapWithKeys(fn (PageTranslation $translation): array => [(string) $translation->locale => $translation->body])
            ->all();

        return $this->normalizer->layoutFromBody($bodies !== [] ? $bodies : [Locales::defaultCode() => $owner->body]);
    }

    /**
     * @throws ValidationException
     */
    public function saveDraft(Page|StorefrontTemplate $owner, mixed $layout): void
    {
        $owner->forceFill(['draft_layout' => $this->normalize($owner, $layout)])->save();
    }

    /**
     * Publishes the current draft (or the given layout) and snapshots it into the version history.
     *
     * @throws ValidationException
     */
    public function publish(Page|StorefrontTemplate $owner, ?User $actor, mixed $layout = null, ?string $notes = null): ContentVersion
    {
        return DB::transaction(function () use ($owner, $actor, $layout, $notes): ContentVersion {
            $published = $layout !== null ? $this->normalize($owner, $layout) : $this->editableLayout($owner);

            $owner->forceFill([
                'draft_layout' => $published,
                'published_layout' => $published,
                'layout_published_at' => CarbonImmutable::now(),
                'layout_publish_at' => null,
            ])->save();

            return $owner->versions()->create([
                'actor_id' => $actor?->id,
                'version_number' => ((int) $owner->versions()->max('version_number')) + 1,
                'status' => self::VERSION_STATUS,
                'snapshot' => ['layout' => $published],
                'change_notes' => $notes,
            ]);
        });
    }

    /**
     * Schedules the current draft to go live at the given time (published by `cms:publish-scheduled`).
     */
    public function schedule(Page|StorefrontTemplate $owner, CarbonImmutable $publishAt): void
    {
        $owner->forceFill(['layout_publish_at' => $publishAt])->save();
    }

    public function cancelSchedule(Page|StorefrontTemplate $owner): void
    {
        $owner->forceFill(['layout_publish_at' => null])->save();
    }

    /**
     * Throws the draft away so the builder starts again from the published layout.
     */
    public function discardDraft(Page|StorefrontTemplate $owner): void
    {
        $owner->forceFill(['draft_layout' => null, 'layout_publish_at' => null])->save();
    }

    /**
     * Loads a published version into the draft (publish it again to make it live).
     */
    public function restore(Page|StorefrontTemplate $owner, ContentVersion $version): void
    {
        $layout = $version->snapshot['layout'] ?? null;

        $owner->forceFill([
            'draft_layout' => $this->tolerantNormalize($owner, $layout) ?? $this->defaultLayout($owner),
        ])->save();
    }

    /**
     * Publishes every scheduled layout whose time has come.
     *
     * @return int Number of layouts published.
     */
    public function publishDueLayouts(): int
    {
        $published = 0;

        foreach ([Page::class, StorefrontTemplate::class] as $modelClass) {
            $modelClass::query()
                ->layoutDueForPublishing()
                ->each(function (Page|StorefrontTemplate $owner) use (&$published): void {
                    $this->publish($owner, null, null, __('Scheduled publish'));
                    $published++;
                });
        }

        return $published;
    }

    /**
     * Normalises a stored layout, tolerating values that no longer validate (e.g. a removed select option).
     *
     * @return array<string, mixed>|null
     */
    private function tolerantNormalize(Page|StorefrontTemplate $owner, mixed $layout): ?array
    {
        if (! is_array($layout)) {
            return null;
        }

        try {
            return $this->normalize($owner, $layout);
        } catch (ValidationException) {
            return $layout;
        }
    }
}
