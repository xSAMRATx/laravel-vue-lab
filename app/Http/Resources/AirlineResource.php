<?php

/*
 * AirlineResource — the JSON shape of an airline (module 9).
 * Flow: AirlineController returns this → toArray() → JSON for levels 67, 69 and 71.
 * deals / deals_count only appear when the controller loaded them (whenLoaded / whenCounted),
 * so a plain airline list stays small.
 */

namespace App\Http\Resources;

use App\Models\Airline;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Airline Larastan (level 96): $this->... reads the model. */
class AirlineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'country' => $this->country,
            // Level 71: withCount('deals') adds deals_count without loading the deals themselves.
            'deals_count' => $this->whenCounted('deals'),
            // Level 67: nested JSON — the airline with its deals inside it.
            'deals' => DealResource::collection($this->whenLoaded('deals')),
        ];
    }
}
