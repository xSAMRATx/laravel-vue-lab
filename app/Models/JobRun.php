<?php

/*
 * JobRun model (levels 74-75) - the status board row for one queued demo job.
 * Flow: QueueLabController creates it as "pending" -> GenerateDealReport updates
 *       it to processing/done -> Level75.vue polls GET /api/queue/runs and draws it.
 * Real apps often use Horizon or a package for this; a tiny table teaches the idea.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobRun extends Model
{
    protected $fillable = ['name', 'status', 'progress', 'message', 'result'];

    protected function casts(): array
    {
        return [
            'progress' => 'integer',
            'result' => 'array', // JSON column <-> PHP array, automatically
        ];
    }
}
