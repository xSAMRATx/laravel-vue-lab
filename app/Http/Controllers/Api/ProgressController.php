<?php

/*
 * ProgressController — saves which levels you finished, so the progress bar survives a page reload.
 * Flow: "Mark done" button → stores/progress.js (Pinia) → axios → routes/api.php → here → level_progress table.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LevelProgress;
use App\Support\Levels;

class ProgressController extends Controller
{
    // GET /api/progress → {"done": [1, 2, 5]}
    public function index(): array
    {
        return ['done' => LevelProgress::query()->orderBy('level')->pluck('level')];
    }

    // POST /api/progress/{level} → mark a level done (doing it twice is harmless).
    public function store(int $level): array
    {
        // Only levels that really exist and are built can be finished.
        abort_unless(Levels::isBuilt($level), 404, 'This level does not exist yet.');

        LevelProgress::firstOrCreate(['level' => $level]);

        return $this->index();
    }

    // DELETE /api/progress/{level} → "not done" again.
    public function destroy(int $level): array
    {
        LevelProgress::where('level', $level)->delete();

        return $this->index();
    }
}
