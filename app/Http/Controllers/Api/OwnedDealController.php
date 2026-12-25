<?php

/*
 * OwnedDealController — deals that BELONG to someone, for logged-in users only (levels 51–53).
 * Flow: Vue → /api/owned-deals (auth:sanctum in routes/api.php) → here → Gate::authorize(...)
 *       → DealPolicy says yes/no → no = 403 before anything changes.
 * The old /api/deals (levels 11–32) stays open for guests, so the earlier levels still work.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDealRequest;
use App\Http\Requests\UpdateDealRequest;
use App\Models\Deal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class OwnedDealController extends Controller
{
    // GET /api/owned-deals → every deal that has an owner, plus what YOU may do with each one.
    public function index(Request $request): Collection
    {
        $user = $request->user();

        return Deal::query()->whereNotNull('user_id')->with('user:id,name')->latest('id')->get()
            ->map(fn (Deal $deal) => [
                'id' => $deal->id,
                'title' => $deal->title,
                'price' => $deal->price,
                'owner' => $deal->user->name,
                'mine' => $deal->user_id === $user->id,
                // The server's answer, asked from the policy. Vue can use it to show/hide buttons.
                'can' => [
                    'update' => $user->can('update', $deal),
                    'delete' => $user->can('delete', $deal),
                ],
            ]);
    }

    // POST /api/owned-deals → create a deal owned by you
    public function store(StoreDealRequest $request): JsonResponse
    {
        Gate::authorize('create', Deal::class); // DealPolicy@create → 403 for "viewer"

        $deal = $request->user()->deals()->create($request->validated()); // user_id is filled in for us

        return response()->json(['id' => $deal->id, 'title' => $deal->title], 201);
    }

    // PUT /api/owned-deals/{deal}
    public function update(UpdateDealRequest $request, Deal $deal): array
    {
        Gate::authorize('update', $deal); // DealPolicy@update → 403 if it isn't yours

        $deal->update($request->validated());

        return ['id' => $deal->id, 'title' => $deal->title, 'price' => $deal->price];
    }

    // DELETE /api/owned-deals/{deal}
    public function destroy(Deal $deal): Response
    {
        Gate::authorize('delete', $deal); // DealPolicy@delete

        $deal->delete();

        return response()->noContent();
    }
}
