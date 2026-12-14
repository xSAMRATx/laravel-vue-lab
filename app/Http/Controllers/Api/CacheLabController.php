<?php

/*
 * CacheLabController (level 83) - watch a slow query become instant.
 * Flow: Level83.vue -> GET /api/cache-lab/stats -> DealStats::cached()
 *       (Cache::remember) -> JSON with the stats, hit/miss and how long it took.
 * DELETE on the same URL forgets the key by hand; saving/deleting any deal
 * forgets it automatically (Deal::booted). Works with the database cache
 * store on SQLite - no Redis needed to learn this.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\DealStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CacheLabController extends Controller
{
    // GET /api/cache-lab/stats?slow_ms=400
    public function index(Request $request): JsonResponse
    {
        // Cap the pretend-slow time so nobody can make the lab sleep for minutes.
        $validated = $request->validate([
            'slow_ms' => ['sometimes', 'integer', 'min:0', 'max:1000'],
        ]);
        $slowMs = (int) ($validated['slow_ms'] ?? 400);

        $started = hrtime(true);
        ['stats' => $stats, 'cached' => $cached] = DealStats::cached($slowMs);
        $ms = (int) round((hrtime(true) - $started) / 1_000_000);

        return response()->json([
            'stats' => $stats,
            'cached' => $cached, // false = miss (queries ran), true = hit (skipped)
            'ms' => $ms,
            'key' => DealStats::KEY,
            'ttl_seconds' => DealStats::TTL_SECONDS,
            'store' => config('cache.default'),
        ]);
    }

    // DELETE /api/cache-lab/stats - the manual "clear cache" button.
    public function destroy(): JsonResponse
    {
        DealStats::forget();

        return response()->json(['message' => 'Cache cleared. The next load is a miss and runs the queries again.']);
    }
}
