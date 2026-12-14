<?php

/*
 * PulseLabController (level 91) - honest status for Laravel Pulse.
 * Pulse is installed and config/pulse.php is committed, but it is OFF by
 * default in this lab: its storage needs MySQL or PostgreSQL, and the lab
 * runs on SQLite. Its migrations were deliberately NOT published/run, so
 * `php artisan migrate` on SQLite stays exactly as before. This endpoint
 * tells Level91.vue what is true on THIS machine, so the page can explain
 * instead of linking to a broken /pulse dashboard.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Pulse\PulseServiceProvider;

class PulseLabController extends Controller
{
    // GET /api/pulse-lab/status
    public function status(): JsonResponse
    {
        $driver = DB::connection()->getDriverName(); // sqlite / mysql / pgsql
        $supported = in_array($driver, ['mysql', 'pgsql'], true);
        $enabled = (bool) config('pulse.enabled');
        $tables = Schema::hasTable('pulse_entries');

        return response()->json([
            'installed' => class_exists(PulseServiceProvider::class),
            'enabled' => $enabled,
            'db_driver' => $driver,
            'db_supported' => $supported,
            'tables_migrated' => $tables,
            // Ready only when ALL of it is true - anything less and /pulse would error.
            'ready' => $supported && $enabled && $tables,
            'dashboard_url' => '/'.trim((string) config('pulse.path', 'pulse'), '/'),
        ]);
    }
}
