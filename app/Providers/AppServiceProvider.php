<?php

namespace App\Providers;

use App\Services\SystemAlertService;
use Carbon\CarbonImmutable;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->alertOnFailedJobs();
    }

    /**
     * Failed jobs are observable (NTF-005): they stay in `failed_jobs` (Monitoring → Failed jobs) and staff who chose
     * the "Background job failed" notification are alerted, throttled.
     */
    protected function alertOnFailedJobs(): void
    {
        Queue::failing(function (JobFailed $event): void {
            rescue(fn () => app(SystemAlertService::class)->jobFailed($event->job->resolveName(), $event->exception), report: true);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
