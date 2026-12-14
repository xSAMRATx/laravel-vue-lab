<?php

/*
 * TagResource — the JSON shape of a tag (module 9, levels 70–71).
 * Flow: DealTagController / AirlineController@counts return this → JSON for Vue.
 * is_featured comes from the pivot row, so it only exists when the tag was loaded through a deal.
 */

namespace App\Http\Resources;

use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tag Larastan (level 96): $this->... reads the model. */
class TagResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'deals_count' => $this->whenCounted('deals'), // level 71 withCount
            // Level 70 pivot data: present only on tags loaded via $deal->tags.
            'is_featured' => $this->whenPivotLoaded('deal_tag', fn () => (bool) $this->pivot->is_featured),
        ];
    }
}
