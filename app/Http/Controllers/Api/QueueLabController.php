<?php

/*
 * QueueLabController (levels 74-75) - dispatch the report job, read its status.
 * Flow: POST /api/queue/report creates a pending JobRun and dispatch()es the job;
 *       with QUEUE_CONNECTION=database that only writes a row in "jobs" and this
 *       request ends in milliseconds. The worker does the slow part later.
 *       GET /api/queue/runs is what Vue polls (level 75).
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateDealReport;
use App\Models\JobRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class QueueLabController extends Controller
{
    // POST /api/queue/report -> 202 Accepted: "queued", not "done". That is honest.
    public function store(): JsonResponse
    {
        $run = JobRun::create([
            'name' => 'GenerateDealReport',
            'status' => 'pending',
            'message' => 'Waiting for a worker. Run: php artisan queue:work',
        ]);

        GenerateDealReport::dispatch($run->id); // level 74: hand the work to the queue

        // With the sync driver (tests) the job already ran; refresh shows "done".
        return response()->json($this->payload($run->refresh()), 202);
    }

    // GET /api/queue/runs -> newest first, plus whether a worker looks alive.
    public function index(): JsonResponse
    {
        return response()->json([
            'queue_connection' => config('queue.default'),
            'waiting_jobs' => $this->waitingJobs(),
            'runs' => JobRun::latest('id')->limit(10)->get()->map(fn (JobRun $run) => $this->payload($run)),
        ]);
    }

    // GET /api/queue/runs/{jobRun} -> one run (route-model binding finds it or 404s).
    public function show(JobRun $jobRun): JsonResponse
    {
        return response()->json($this->payload($jobRun));
    }

    // Rows still sitting in the database queue = no worker has taken them yet.
    private function waitingJobs(): ?int
    {
        return config('queue.default') === 'database' ? DB::table('jobs')->count() : null;
    }

    private function payload(JobRun $run): array
    {
        return [
            'id' => $run->id,
            'name' => $run->name,
            'status' => $run->status,
            'progress' => $run->progress,
            'message' => $run->message,
            'result' => $run->result,
            'created_at' => $run->created_at?->toIso8601String(),
            'updated_at' => $run->updated_at?->toIso8601String(),
        ];
    }
}
