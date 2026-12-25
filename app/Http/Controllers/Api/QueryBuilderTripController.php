<?php

/*
 * QueryBuilderTripController — the same list as TripController, written with spatie/laravel-query-builder (level 60).
 * Flow: GET /api/qb/trips?filter[city]=Bangkok&filter[title]=dha&filter[max_price]=30000&sort=-price&page=2
 *       → QueryBuilder reads filter[…] and sort from the URL → allowed? builds the query : 400 error → paginate → JSON.
 * Compare: TripController needs a FormRequest + a when() per filter. Here the allowed lists ARE the rules.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class QueryBuilderTripController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $trips = QueryBuilder::for(Trip::class)
            ->allowedFilters([
                AllowedFilter::partial('title'),   // filter[title]=dha → title LIKE '%dha%'
                AllowedFilter::exact('city'),      // filter[city]=Bangkok → city = 'Bangkok'
                AllowedFilter::exact('active'),    // filter[active]=1
                // Your own rule for a filter: filter[max_price]=30000 → price <= 30000
                AllowedFilter::callback('max_price', fn (Builder $query, $value) => $query->where('price', '<=', (int) $value)),
            ])
            ->allowedSorts(['price', 'departs_on', 'title', 'nights']) // sort=price (low → high), sort=-price (high → low)
            ->defaultSort('departs_on')
            ->paginate(10)
            ->appends(request()->query()); // keep filter[…] and sort in the page links

        return TripResource::collection($trips);
    }
}
