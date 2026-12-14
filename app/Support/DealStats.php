<?php

/*
 * DealStats (level 83) - one slow aggregate over the lab deals, cached.
 * Flow: CacheLabController asks cached() -> first time the closure runs the
 *       queries (and "sleeps" to pretend they are slow) -> Cache::remember
 *       stores the result for 60 seconds -> later calls skip the queries.
 * Deal's booted() calls forget() on every save/delete, so the numbers can
 * never stay stale after the data changes. That pair (remember + forget on
 * change) is the whole caching pattern most apps need.
 */

namespace App\Support;

use App\Models\Deal;
use Illuminate\Support\Facades\Cache;

class DealStats
{
    // One named key, shared by the reader (here) and the forgetter (Deal model).
    public const KEY = 'lab.deal-stats';

    public const TTL_SECONDS = 60;

    public static function forget(): void
    {
        Cache::forget(self::KEY);
    }

    /**
     * @return array{stats: array, cached: bool} cached=true means "served from cache, queries skipped"
     */
    public static function cached(int $slowMs = 400): array
    {
        $hit = Cache::has(self::KEY);

        $stats = Cache::remember(self::KEY, self::TTL_SECONDS, function () use ($slowMs) {
            // DEMO ONLY: pretend this report query is slow (a real one might scan
            // millions of rows). $slowMs is capped by the controller; tests pass 0.
            if ($slowMs > 0) {
                usleep($slowMs * 1000);
            }

            $deals = Deal::query()->whereNull('user_id'); // lab deals only, like DealController

            return [
                'total' => (clone $deals)->count(),
                'active' => (clone $deals)->where('active', true)->count(),
                'average_price' => (int) round((clone $deals)->avg('price') ?? 0),
                'cheapest' => (clone $deals)->min('price'),
                'priciest' => (clone $deals)->max('price'),
                'computed_at' => now()->toIso8601String(),
            ];
        });

        return ['stats' => $stats, 'cached' => $hit];
    }
}
