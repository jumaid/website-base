<?php

namespace App\Services;

use App\Support\NotificationTypeRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * System alerts raised outside a domain service (NTF-005): staff are told when a background job fails.
 */
class SystemAlertService
{
    /** At most one failed-job alert per this many minutes, so a broken mailer cannot flood staff. */
    public const int JOB_FAILED_THROTTLE_MINUTES = 15;

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Alert staff that a queued job failed for good. Throttled, and never recursive: if the alert itself fails, the
     * throttle swallows the follow-up failure.
     */
    public function jobFailed(string $jobName, Throwable $exception): void
    {
        if (! Cache::add('notifications:job-failed-alert', true, now()->addMinutes(self::JOB_FAILED_THROTTLE_MINUTES))) {
            return;
        }

        $this->notifications->notifyStaff(
            NotificationTypeRegistry::STAFF_JOB_FAILED,
            'Background job failed: '.class_basename($jobName),
            Str::limit($exception->getMessage(), 300).' Further failures in the next '.self::JOB_FAILED_THROTTLE_MINUTES.' minutes are not alerted; see the failed jobs page.',
            route('failed-jobs.index'),
            'failed_job:'.class_basename($jobName),
        );
    }
}
