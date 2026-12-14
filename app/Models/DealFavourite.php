<?php

/*
 * DealFavourite model (level 100) — one saved deal in the wishlist.
 * Flow: FavouriteController asks this model → Eloquent writes SQL →
 * FavouriteResource turns it (with its deal) into JSON for Level100.vue.
 * Like progress, the wishlist is one shared lab list (no login needed);
 * in a real app you would add a user_id column and scope every query to
 * $request->user() — that is exactly the "build your own variant" challenge.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealFavourite extends Model
{
    use HasFactory;

    // Only these columns may be filled from a request (mass-assignment guard).
    protected $fillable = ['deal_id', 'note'];

    // The deal this favourite points at. $favourite->deal runs one SELECT.
    /** @return BelongsTo<Deal, $this> */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}
