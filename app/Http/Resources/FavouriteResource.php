<?php

/*
 * FavouriteResource (level 100) — the JSON shape of one wishlist entry.
 * The deal inside reuses DealResource, so a deal looks the same everywhere
 * in the API (level 17's lesson, applied again).
 */

namespace App\Http\Resources;

use App\Models\DealFavourite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DealFavourite Larastan (level 96): $this->... reads the model. */
class FavouriteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'note' => $this->note,
            'deal' => new DealResource($this->whenLoaded('deal')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
