<?php

/*
 * TripResource — what one trip looks like in JSON (module 7).
 * Flow: a controller returns TripResource::collection($paginator) → Laravel adds "meta" and "links"
 *       (page numbers, total…) next to "data" automatically → Vue reads both.
 */

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'city' => $this->city,
            'airline' => $this->airline,
            'price' => $this->price,
            'price_label' => 'BDT '.number_format($this->price),
            'nights' => $this->nights,
            'active' => $this->active,
            'departs_on' => $this->departs_on?->toDateString(), // "2027-01-15"
        ];
    }
}
