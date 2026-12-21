<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\FailedJobActionRequest;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Monitoring → Failed jobs (NTF-005): queued jobs (emails, push notifications, …) that failed after all retries, with
 * retry and delete. Read-only otherwise; the rows come from Laravel's `failed_jobs` table.
 */
class FailedJobController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();

        $jobs = DB::table('failed_jobs')
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('payload', 'like', "%{$search}%")
                ->orWhere('exception', 'like', "%{$search}%")))
            ->latest('failed_at')
            ->paginate(Pagination::perPage($request, 20))
            ->withQueryString()
            ->through(fn (object $job): array => self::present((array) $job));

        return Inertia::render('management/FailedJobs/Index', [
            'jobs' => $jobs,
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * @param  array<string, mixed>  $row  A `failed_jobs` row.
     * @return array{uuid: string, name: string, queue: string, connection: string, error: string, failed_at: string}
     */
    private static function present(array $row): array
    {
        $payload = json_decode(is_string($row['payload'] ?? null) ? $row['payload'] : '', true);
        $exception = is_string($row['exception'] ?? null) ? $row['exception'] : '';

        return [
            'uuid' => is_string($row['uuid'] ?? null) ? $row['uuid'] : '',
            'name' => is_array($payload) && is_string($payload['displayName'] ?? null) ? $payload['displayName'] : 'Job',
            'queue' => is_string($row['queue'] ?? null) ? $row['queue'] : '',
            'connection' => is_string($row['connection'] ?? null) ? $row['connection'] : '',
            'error' => Str::limit(Str::before($exception, "\n"), 300),
            'failed_at' => is_string($row['failed_at'] ?? null) ? $row['failed_at'] : '',
        ];
    }

    public function retry(FailedJobActionRequest $request, string $uuid): RedirectResponse
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);

        Artisan::call('queue:retry', ['id' => [$uuid]]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Job pushed back onto the queue.')]);

        return back();
    }

    public function destroy(FailedJobActionRequest $request, string $uuid): RedirectResponse
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->delete() > 0, 404);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Failed job deleted.')]);

        return back();
    }
}
