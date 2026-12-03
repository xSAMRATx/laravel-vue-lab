<?php

/*
 * LevelProgress model — one row = one finished level.
 * Flow: ProgressController creates/deletes these rows; GET /api/progress lists them for the progress bar.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LevelProgress extends Model
{
    // Laravel would guess "level_progresses", so we name the table ourselves.
    protected $table = 'level_progress';

    protected $fillable = ['level'];
}
