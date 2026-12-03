<?php

/*
 * DealResource — decides exactly what JSON a deal looks like (level 17).
 * Flow: DealController returns this → Laravel calls toArray() → JSON goes to Vue.
 * Why: the database columns can change without breaking the Vue pages, and we can add handy fields.
 */

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
