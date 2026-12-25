<?php

/*
 * ScoutTripController — search with Laravel Scout, "database" driver (level 61).
 * Flow: GET /api/scout/trips?q=bang → Trip::search('bang') → Scout's database engine writes
 *       WHERE (title LIKE '%bang%' OR city LIKE … OR airline LIKE …) from Trip::toSearchableArray()
 *       → paginate() → TripResource → JSON.
 * Why Scout? The same Trip::search() code works later with Meilisearch, Typesense or Algolia —
 * change SCOUT_DRIVER in .env and nothing here changes.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ScoutTripController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:60'],
            'only_active' => ['sometimes', 'boolean'],
        ]);

        $trips = Trip::search($validated['q'] ?? '')
            // Extra normal WHERE rules next to the search (database driver only):
            ->when($request->boolean('only_active'), fn ($search) => $search->where('active', true))
            ->paginate(10)
            ->withQueryString();

        return TripResource::collection($trips)
            ->additional(['driver' => config('scout.driver')]); // shown in the demo: "database"
    }
}
