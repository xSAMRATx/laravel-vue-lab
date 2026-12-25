<?php

/*
 * TripController — ONE list endpoint that grows level by level (module 7).
 * Flow: Vue → GET /api/trips?search=…&active=…&min_price=…&sort=…&page=… → TripIndexRequest checks it
 *       → the query below adds only the parts that were sent → paginate() → TripResource → JSON with data + meta + links.
 * Level 56: paginate()   Level 57: search   Level 58: filters + sort   Level 59: Vue keeps all of it in the URL.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TripIndexRequest;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TripController extends Controller
{
    public function index(TripIndexRequest $request): AnonymousResourceCollection
    {
        $options = $request->validated(); // only values that passed the rules

        $trips = Trip::query()
            // Level 57: search in title, city and airline. The (…) group keeps the ORs together,
            // so "search AND active" stays correct: WHERE (title LIKE … OR city LIKE …) AND active = 1
            ->when($options['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('airline', 'like', "%{$search}%");
                });
            })
            // Level 58: filters. when() only adds the WHERE if the value was sent.
            ->when($options['city'] ?? null, fn ($query, $city) => $query->where('city', $city))
            ->when(isset($options['active']), fn ($query) => $query->where('active', (bool) $options['active']))
            ->priceBetween($options['min_price'] ?? null, $options['max_price'] ?? null) // a scope on the Trip model
            // Level 58: sort. Safe because TripIndexRequest only allows the whitelisted column names.
            ->orderBy($options['sort'] ?? 'departs_on', $options['direction'] ?? 'asc')
            ->orderBy('id') // tie-breaker: rows with the same price keep a stable order across pages
            // Level 56: paginate() reads ?page= by itself, runs a COUNT(*) for the total and LIMIT/OFFSET for the rows.
            ->paginate($options['per_page'] ?? 10)
            ->withQueryString(); // keep ?search=…&sort=… in the "next page" links Laravel builds

        return TripResource::collection($trips)
            ->additional(['cities' => Trip::query()->distinct()->orderBy('city')->pluck('city')]); // for the city menu
    }
}
