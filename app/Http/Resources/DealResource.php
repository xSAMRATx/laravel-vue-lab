<?php

/*
 * DealResource — decides exactly what JSON a deal looks like (level 17).
 * Flow: DealController returns this → Laravel calls toArray() → JSON goes to Vue.
 * Why: the database columns can change without breaking the Vue pages, and we can add handy fields.
 * Module 9 adds airline_id / sort_order, plus airline and tags when a controller loaded them.
 */

namespace App\Http\Resources;

use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Deal Larastan (level 96): $this->... reads the model. */
class DealResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'price' => $this->price,
            'price_label' => 'BDT '.number_format($this->price),    // ready to show: "BDT 32,000"
            'active' => $this->active,
            'user_id' => $this->user_id, // owner (level 51), null = sample "lab deal"
            'airline_id' => $this->airline_id, // parent airline (level 67), null = none chosen yet
            'sort_order' => $this->sort_order, // drag position (level 72), 0 = never ordered
            // Nested parent, only when loaded with ->with('airline') (levels 67–69, 72).
            'airline' => $this->whenLoaded('airline', fn () => $this->airline
                ? ['id' => $this->airline->id, 'name' => $this->airline->name]
                : null),
            // Nested tags with pivot data, only when loaded (level 70).
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
