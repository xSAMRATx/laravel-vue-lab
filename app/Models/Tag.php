<?php

/*
 * Tag model — one row in the "tags" table (module 9, level 70).
 * Flow: DealTagController asks this model → the deal_tag pivot table links tags to deals.
 * Many-to-many both ways: a deal has many tags AND a tag belongs to many deals.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $fillable = ['name', 'slug'];

    // Level 70: belongsToMany goes through the deal_tag pivot table.
    // withPivot('is_featured') also loads that extra column, as $deal->pivot->is_featured.
    /** @return BelongsToMany<Deal, $this> */
    public function deals(): BelongsToMany
    {
        return $this->belongsToMany(Deal::class)->withPivot('is_featured')->withTimestamps();
    }
}
