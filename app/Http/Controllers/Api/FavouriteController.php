<?php

/*
 * FavouriteController (level 100, the final-project worked example).
 * The whole feature in three small methods, using only things from earlier
 * levels: validation → 422 (14), a model + relationship (67), an API
 * Resource (17), and honest status codes (201 created, 200 already there,
 * 204 deleted). Routes are in routes/api.php under "Module 12".
 * Open to guests like progress: one shared lab wishlist on your own PC.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FavouriteResource;
use App\Models\Deal;
use App\Models\DealFavourite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FavouriteController extends Controller
{
    // GET /api/favourites → the wishlist, newest first, each with its deal.
    public function index(): AnonymousResourceCollection
    {
        return FavouriteResource::collection(
            DealFavourite::with('deal')->latest()->get() // with() = eager load, no N+1 (level 68)
        );
    }

    // POST /api/favourites {deal_id, note?} → save a deal (or update its note).
    public function store(Request $request): JsonResponse
    {
        // Two simple fields, so inline validation is fine (a FormRequest
        // earns its keep from three fields up). Bad input → 422 (level 14).
        $validated = $request->validate([
            'deal_id' => ['required', 'integer', 'exists:deals,id'],
            'note' => ['nullable', 'string', 'max:120'],
        ]);

        // updateOrCreate: favouriting twice updates the note instead of
        // crashing on the unique deal_id — the button is safe to tap twice.
        $favourite = DealFavourite::updateOrCreate(
            ['deal_id' => $validated['deal_id']],
            ['note' => $validated['note'] ?? null],
        );

        return (new FavouriteResource($favourite->load('deal')))
            ->response()
            ->setStatusCode($favourite->wasRecentlyCreated ? 201 : 200);
    }

    // DELETE /api/favourites/{deal} → remove that deal from the wishlist.
    public function destroy(Deal $deal): Response
    {
        $deal->favourite()->delete(); // deleting nothing is fine: still 204

        return response()->noContent();
    }
}
