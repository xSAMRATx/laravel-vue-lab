<?php

/*
 * DealController — answers the /api/deals requests that the Vue pages send with axios.
 * Flow: Vue (axios) → routes/api.php → this controller → Deal model (SQL) → DealResource → JSON back to Vue.
 * Used by levels 13–18 and the Pinia store in level 30.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDealRequest;
use App\Http\Requests\UpdateDealRequest;
use App\Http\Resources\DealResource;
use App\Models\Deal;

class DealController extends Controller
{
    // GET /api/deals → list of deals (newest first)
    public function index()
    {
        $deals = Deal::query()->latest('id')->limit(50)->get(); // limit for now; real pagination is module 6

        return DealResource::collection($deals);
    }

    // GET /api/deals/{deal} → one deal. Laravel finds the row from the {deal} id ("route model binding")
    // and answers 404 by itself if it does not exist.
    public function show(Deal $deal)
    {
        return new DealResource($deal);
    }

    // POST /api/deals → create. StoreDealRequest validates first; if anything is wrong
    // Laravel stops here and sends 422 with the errors, so this code only runs with valid data.
    public function store(StoreDealRequest $request)
    {
        $deal = Deal::create($request->validated());

        return (new DealResource($deal))->response()->setStatusCode(201); // 201 = "Created"
    }

    // PUT /api/deals/{deal} → update an existing deal.
    public function update(UpdateDealRequest $request, Deal $deal)
    {
        $deal->update($request->validated());

        return new DealResource($deal);
    }

    // DELETE /api/deals/{deal} → delete. 204 = "done, nothing to send back".
    public function destroy(Deal $deal)
    {
        $deal->delete();

        return response()->noContent();
    }
}
