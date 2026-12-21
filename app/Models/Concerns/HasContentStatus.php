<?php

namespace App\Models\Concerns;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Draft → review → scheduled → published workflow for CMS content (CMS-003, WEB-010).
 *
 * @property ContentStatus $status
 */
trait HasContentStatus
{
    public function initializeHasContentStatus(): void
    {
        $this->mergeCasts([
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ]);
    }

    /**
     * Content that the public website may show right now.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value)
            ->where(function (Builder $innerQuery): void {
                $innerQuery->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /**
     * Scheduled content whose publish time has passed.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function dueForPublishing(Builder $query): void
    {
        $query->where('status', ContentStatus::Scheduled->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
