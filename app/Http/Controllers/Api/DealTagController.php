<?php

/*
 * DealTagController — many-to-many with pivot data (level 70).
 * Flow: Vue checkboxes → PUT /api/deals/{deal}/tags → sync() attaches new tags,
 * detaches unticked ones and updates is_featured on the pivot, all in one call.
 * Open to guests like levels 1–44, but only for lab deals (owned deals answer 404).
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncDealTagsRequest;
use App\Http\Resources\DealResource;
use App\Models\Deal;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;

class DealTagController extends Controller
{
    // GET /api/deals/{deal}/tags → the deal, its tags, and every tag for the checkboxes.
    public function index(Deal $deal): JsonResponse
    {
        abort_if($deal->user_id !== null, 404); // owned deal = not a lab deal

        return response()->json($this->shape($deal));
    }

    // PUT /api/deals/{deal}/tags → make the deal's tags exactly what Vue sent.
    public function update(SyncDealTagsRequest $request, Deal $deal): JsonResponse
    {
        abort_if($deal->user_id !== null, 404);

        // sync() wants [tag_id => pivot columns]. It attaches, detaches AND updates pivot
        // data to match — that is why one Save button can do all three jobs.
        $pivot = collect($request->validated()['tags'])
            ->mapWithKeys(fn (array $tag) => [$tag['id'] => ['is_featured' => $tag['is_featured'] ?? false]])
            ->all();
        $deal->tags()->sync($pivot);

        // Level 73: a pivot change is not a model change, so log it by hand.
        // The causer is the logged-in user, or nobody (guest) — both are fine.
        activity()
            ->performedOn($deal)
            ->causedBy($request->user())
            ->withProperties(['tags' => $deal->tags()->pluck('name')->all()])
            ->log('Deal tags updated');

        return response()->json($this->shape($deal->fresh()));
    }

    // One shape for both answers: the deal with its tags (pivot included) + all tags.
    private function shape(Deal $deal): array
    {
        $deal->load(['airline:id,name', 'tags' => fn ($q) => $q->orderBy('name')]);

        return [
            'deal' => new DealResource($deal),
            'all_tags' => Tag::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ];
    }
}
