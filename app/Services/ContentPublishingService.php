<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\Page;
use App\Support\InvalidStatusTransitionException;
use Carbon\CarbonImmutable;

/**
 * Enforces the CMS draft → review → scheduled → published workflow (CMS-003, WEB-010).
 */
class ContentPublishingService
{
    /**
     * Content models that use the publishing workflow.
     *
     * @var list<class-string<Page|Article>>
     */
    public const array CONTENT_MODELS = [Page::class, Article::class];

    /**
     * Resolves the status/published_at attributes for a save, validating the transition from the current status.
     *
     * @return array{status: ContentStatus, published_at: CarbonImmutable|null}
     */
    public function resolveStatusAttributes(Page|Article|null $content, ContentStatus $target, ?string $publishedAt): array
    {
        $current = $content?->status;

        if ($content !== null && $current instanceof ContentStatus && ! $current->canTransitionTo($target)) {
            throw InvalidStatusTransitionException::for(
                class_basename($content),
                $current->value,
                $target->value,
            );
        }

        $publishAt = blank($publishedAt) ? null : CarbonImmutable::parse($publishedAt);

        if ($target === ContentStatus::Published && $publishAt === null) {
            $publishAt = CarbonImmutable::now();
        }

        return [
            'status' => $target,
            'published_at' => $publishAt,
        ];
    }

    /**
     * Publishes all scheduled content whose publish time has passed.
     *
     * @return int Number of records published.
     */
    public function publishDueContent(): int
    {
        $published = 0;

        foreach (self::CONTENT_MODELS as $modelClass) {
            $modelClass::query()
                ->dueForPublishing()
                ->each(function (Page|Article $content) use (&$published): void {
                    $content->update(['status' => ContentStatus::Published]);
                    $published++;
                });
        }

        return $published;
    }
}
