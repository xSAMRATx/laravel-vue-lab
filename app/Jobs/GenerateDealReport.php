<?php

/*
 * GenerateDealReport (levels 74-75) - your first queued job.
 * Flow: POST /api/queue/report -> dispatch() puts a row in the "jobs" table and
 *       answers at once -> a worker (`php artisan queue:work`, or the queue:listen
 *       inside `composer run dev`) picks it up and runs handle() in the background.
 * Only the JobRun id travels with the job: ids are small and always fresh when
 * the worker finally runs (a whole model could be stale by then).
 */

namespace App\Jobs;

use App\Models\Deal;
use App\Models\JobRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

// "implements ShouldQueue" is the whole trick: without it dispatch() would run
// handle() immediately, inside the web request, and the user would wait.
class GenerateDealReport implements ShouldQueue
{
    use Queueable;

    // If handle() throws, the worker retries this many times, then the job lands
    // in failed_jobs (`php artisan queue:failed` shows them, queue:retry re-runs).
    public int $tries = 3;

    public function __construct(public int $jobRunId) {}

    public function handle(): void
    {
        $run = JobRun::findOrFail($this->jobRunId);
        $run->update(['status' => 'processing', 'progress' => 0, 'message' => 'Worker picked it up - counting deals...']);

        // Pretend the report is slow work (a big export, a PDF, an API call).
        // Each step updates progress so level 75 can draw a moving bar.
        foreach ([20, 40, 60, 80] as $progress) {
            usleep(200_000); // 0.2s per step - visible, but never annoying
            $run->update(['progress' => $progress]);
        }

        $deals = Deal::query()->whereNull('user_id'); // the shared lab deals only
        $cheapest = (clone $deals)->orderBy('price')->first();

        $run->update([
            'status' => 'done',
            'progress' => 100,
            'message' => 'Report ready.',
            'result' => [
                'deals' => $deals->count(),
                'total_price' => (int) $deals->sum('price'),
                'cheapest' => $cheapest?->title,
                'cheapest_price' => $cheapest?->price,
            ],
        ]);
    }

    // Runs after the last retry fails, so the status board never lies.
    public function failed(Throwable $exception): void
    {
        JobRun::whereKey($this->jobRunId)->update([
            'status' => 'failed',
            'message' => 'Failed: '.$exception->getMessage(),
        ]);
    }
}
