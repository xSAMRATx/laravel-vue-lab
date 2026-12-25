<?php

/*
 * AirlineController — module 9 relationship demos (levels 67, 68 and 71).
 * Flow: Vue (axios) → routes/api.php → here → Airline/Tag models → resources → JSON.
 * Open to guests like levels 1–44, and only "lab deals" (no owner) are nested/counted,
 * the same rule DealController uses — owned deals stay private to module 6.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AirlineResource;
use App\Http\Resources\TagResource;
use App\Models\Airline;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AirlineController extends Controller
{
    // GET /api/airlines → every airline with its deals nested inside (level 67).
    // Level 69 also uses this list to fill the parent <select>.
    public function index(): AnonymousResourceCollection
    {
        $airlines = Airline::query()
            // with() = eager loading (level 68): ONE extra query loads every deal,
            // instead of one query per airline when Vue asks for them.
            ->with(['deals' => fn ($q) => $q->whereNull('user_id')->orderBy('sort_order')->orderBy('id')])
            ->orderBy('name')
            ->get();

        return AirlineResource::collection($airlines);
    }

    // GET /api/eager-loading-demo?mode=lazy|eager → the SAME data both ways, with the
    // real query count for each (level 68). Alt+click the buttons (Flow Tracer) or open
    // Debugbar to see the same queries from the outside.
    public function eagerDemo(Request $request): JsonResponse
    {
        $data = $request->validate(['mode' => ['required', 'in:lazy,eager']]); // one simple field → inline is fine

        // Count only the queries this demo runs: clear the log, run, then count it.
        DB::connection()->enableQueryLog();
        DB::connection()->flushQueryLog();

        if ($data['mode'] === 'lazy') {
            // The N+1 problem: 1 query for the airlines, then +1 per airline for its deals.
            $airlines = Airline::query()->orderBy('name')->get();
            $rows = $airlines->map(fn (Airline $airline) => [
                'name' => $airline->name,
                'deals' => $airline->deals->whereNull('user_id')->pluck('title')->values(), // ← one query each time
            ]);
        } else {
            // The fix: with('deals') loads all deals in ONE more query, whatever N is.
            $airlines = Airline::query()
                ->with(['deals' => fn ($q) => $q->whereNull('user_id')])
                ->orderBy('name')
                ->get();
            $rows = $airlines->map(fn (Airline $airline) => [
                'name' => $airline->name,
                'deals' => $airline->deals->pluck('title')->values(), // already loaded: no query
            ]);
        }

        $queryCount = count(DB::connection()->getQueryLog());
        DB::connection()->disableQueryLog();

        return response()->json([
            'mode' => $data['mode'],
            'airlines_count' => $airlines->count(),
            'query_count' => $queryCount,
            'airlines' => $rows,
        ]);
    }

    // GET /api/relationship-counts?direction=desc|asc → counts without loading rows (level 71).
    // withCount adds a deals_count column in SQL; orderBy can then sort by it.
    public function counts(Request $request): JsonResponse
    {
        $data = $request->validate(['direction' => ['sometimes', 'in:asc,desc']]);
        $direction = $data['direction'] ?? 'desc';

        // Count only lab deals, like everywhere else in the open demos.
        $labDeals = fn ($q) => $q->whereNull('deals.user_id');

        return response()->json([
            'direction' => $direction,
            'airlines' => AirlineResource::collection(
                Airline::query()->withCount(['deals' => $labDeals])->orderBy('deals_count', $direction)->orderBy('name')->get()
            ),
            'tags' => TagResource::collection(
                Tag::query()->withCount(['deals' => $labDeals])->orderBy('deals_count', $direction)->orderBy('name')->get()
            ),
        ]);
    }
}
