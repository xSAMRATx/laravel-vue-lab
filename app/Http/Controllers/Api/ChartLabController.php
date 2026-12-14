<?php

/*
 * ChartLabController (level 89) - the numbers behind the dashboard chart.
 * A chart wants aggregates, not raw rows: deals per airline (count + average
 * price) and the cheapest deals. Level89.vue feeds this straight into
 * vue-chartjs. The relationship from module 9 does the grouping:
 * Airline::withCount('deals') + withAvg - one query, no N+1 (level 68).
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Airline;
use App\Models\Deal;
use Illuminate\Http\JsonResponse;

class ChartLabController extends Controller
{
    // GET /api/chart-lab/deals
    public function deals(): JsonResponse
    {
        $airlines = Airline::query()
            ->withCount(['deals' => fn ($q) => $q->whereNull('user_id')])
            ->withAvg(['deals' => fn ($q) => $q->whereNull('user_id')], 'price')
            ->orderByDesc('deals_count')
            ->get()
            ->map(fn (Airline $airline) => [
                'name' => $airline->name,
                'deals' => $airline->deals_count,
                'average_price' => (int) round($airline->deals_avg_price ?? 0),
            ]);

        $cheapest = Deal::query()->whereNull('user_id')->orderBy('price')->limit(6)
            ->get(['title', 'price'])
            ->map(fn (Deal $deal) => ['title' => $deal->title, 'price' => $deal->price]);

        return response()->json(['airlines' => $airlines, 'cheapest' => $cheapest]);
    }
}
