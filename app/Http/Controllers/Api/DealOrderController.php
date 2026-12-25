<?php

/*
 * DealOrderController — save the drag-to-reorder position (level 72, vuedraggable).
 * Flow: Vue drags rows → PUT /api/deal-order {ids: [3, 1, 2]} → sort_order becomes
 * 1, 2, 3 in that order → a reload (GET /api/deal-order) shows the same order.
 * Open to guests like levels 1–44, but only lab deals can be reordered.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderDealsRequest;
use App\Http\Resources\DealResource;
use App\Models\Deal;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DealOrderController extends Controller
{
    // GET /api/deal-order → lab deals in their saved order (unordered ones, sort_order 0, last by id).
    public function index(): AnonymousResourceCollection
    {
        return DealResource::collection($this->orderedDeals());
    }

    // PUT /api/deal-order → write the new positions, all-or-nothing in a transaction.
    public function update(ReorderDealsRequest $request): AnonymousResourceCollection
    {
        $ids = $request->validated()['ids'];

        // Owned deals are not lab deals: refuse the whole list rather than silently skip one.
        $labCount = Deal::query()->whereNull('user_id')->whereIn('id', $ids)->count();
        if ($labCount !== count($ids)) {
            throw ValidationException::withMessages(['ids' => 'Only lab deals (no owner) can be reordered here.']);
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                // Query-builder update: no model events, so level 73's log stays quiet.
                Deal::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        return DealResource::collection($this->orderedDeals());
    }

    private function orderedDeals(): EloquentCollection
    {
        return Deal::query()
            ->whereNull('user_id')
            ->with('airline:id,name')
            ->orderByRaw('CASE WHEN sort_order = 0 THEN 1 ELSE 0 END') // 0 = never ordered → after the ordered ones
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(50)
            ->get();
    }
}
