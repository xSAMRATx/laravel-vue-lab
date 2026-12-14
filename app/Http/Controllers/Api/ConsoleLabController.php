<?php

/*
 * ConsoleLabController (level 85) - the web window onto the Artisan command.
 * GET  /api/console-lab/status -> when lab:deals-report last ran (from cache)
 * POST /api/console-lab/run    -> run it now with Artisan::call and show output
 * In a real app you would NOT let the web run commands; here it is a safe,
 * read-only report on your own PC, and it proves the command and the
 * scheduler (routes/console.php) run exactly the same code.
 */

namespace App\Http\Controllers\Api;

use App\Console\Commands\DealsReportCommand;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class ConsoleLabController extends Controller
{
    public function status(): JsonResponse
    {
        return response()->json([
            'command' => 'php artisan lab:deals-report',
            'schedule' => 'daily at 08:00 (routes/console.php)',
            'last_run' => Cache::get(DealsReportCommand::LAST_RUN_KEY),
        ]);
    }

    public function run(): JsonResponse
    {
        Artisan::call('lab:deals-report');

        return response()->json([
            'output' => trim(Artisan::output()),
            'last_run' => Cache::get(DealsReportCommand::LAST_RUN_KEY),
        ]);
    }
}
