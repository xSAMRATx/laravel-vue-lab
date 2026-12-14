<?php

/*
 * Airline model — one row in the "airlines" table (module 9, level 67).
 * Flow: AirlineController asks this model → Eloquent writes the SQL → AirlineResource makes JSON.
 * The one relationship that matters here: an airline HAS MANY deals.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Airline extends Model
{
    protected $fillable = ['name', 'country'];

    // Level 67: hasMany = "look in deals.airline_id for my id".
    // $airline->deals runs: SELECT * FROM deals WHERE airline_id = ?
    /** @return HasMany<Deal, $this> */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }
}
