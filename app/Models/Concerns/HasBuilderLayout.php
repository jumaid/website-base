<?php

namespace App\Models\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Draft + published website-builder layouts (JSON documents) with optional scheduled publishing.
 *
 * @property array<string, mixed>|null $draft_layout
 * @property array<string, mixed>|null $published_layout
 * @property CarbonImmutable|null $layout_publish_at
 * @property CarbonImmutable|null $layout_published_at
 */
trait HasBuilderLayout
{
    public function initializeHasBuilderLayout(): void
    {
        $this->mergeCasts([
            'draft_layout' => 'array',
            'published_layout' => 'array',
            'layout_publish_at' => 'datetime',
            'layout_published_at' => 'datetime',
        ]);
    }

    /**
     * Whether the draft differs from what is live.
     */
    public function hasUnpublishedLayoutChanges(): bool
    {
        return $this->draft_layout !== null && $this->draft_layout !== $this->published_layout;
    }

    /**
     * Records whose scheduled layout publish time has passed.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function layoutDueForPublishing(Builder $query): void
    {
        $query->whereNotNull('layout_publish_at')->where('layout_publish_at', '<=', now());
    }
}
