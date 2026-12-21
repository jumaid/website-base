<?php

namespace App\Models\Concerns;

use App\Support\AuditLogger;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(function ($model): void {
            $actorId = auth()->id();

            app(AuditLogger::class)->logModel(
                action: 'created',
                model: $model,
                before: null,
                after: $model->getAttributes(),
                actorId: is_int($actorId) ? $actorId : null,
                ipAddress: request()->ip(),
                userAgent: request()->userAgent(),
            );
        });

        static::updated(function ($model): void {
            $actorId = auth()->id();

            app(AuditLogger::class)->logModel(
                action: 'updated',
                model: $model,
                before: array_intersect_key($model->getOriginal(), $model->getChanges()),
                after: $model->getChanges(),
                actorId: is_int($actorId) ? $actorId : null,
                ipAddress: request()->ip(),
                userAgent: request()->userAgent(),
            );
        });

        static::deleted(function ($model): void {
            $actorId = auth()->id();

            app(AuditLogger::class)->logModel(
                action: 'deleted',
                model: $model,
                before: $model->getOriginal(),
                after: null,
                actorId: is_int($actorId) ? $actorId : null,
                ipAddress: request()->ip(),
                userAgent: request()->userAgent(),
            );
        });
    }
}
