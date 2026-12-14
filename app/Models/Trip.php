<?php

/*
 * Trip model — one row in the "trips" table (module 7: real-world lists).
 * Flow: TripController (levels 56–59), QueryBuilderTripController (level 60) and ScoutTripController (level 61)
 *       ask this model for rows → TripResource turns each one into JSON.
 * Read-only in the lab: no route creates, edits or deletes trips, so guests can't break anything.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;

/** @property Carbon|null $departs_on Larastan (level 96): the 'date' cast below, stated for static analysis. */
class Trip extends Model
{
    // Level 61: Laravel Scout. Adds Trip::search('bang'). With the "database" driver there is
    // no search server — Scout writes the SQL for you (see toSearchableArray below).
    use Searchable;

    protected $fillable = ['title', 'city', 'airline', 'price', 'nights', 'active', 'departs_on'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'nights' => 'integer',
            'active' => 'boolean',
            'departs_on' => 'date',
        ];
    }

    // Level 61: the columns Scout searches. The database driver turns these into
    // WHERE title LIKE '%bang%' OR city LIKE '%bang%' OR airline LIKE '%bang%'.
    public function toSearchableArray(): array
    {
        return [
            'title' => $this->title,
            'city' => $this->city,
            'airline' => $this->airline,
        ];
    }

    // Level 60: a "scope" = a reusable piece of query. Trip::query()->priceBetween(10000, 30000)
    public function scopePriceBetween(Builder $query, ?int $min, ?int $max): Builder
    {
        return $query
            ->when($min !== null, fn ($q) => $q->where('price', '>=', $min))
            ->when($max !== null, fn ($q) => $q->where('price', '<=', $max));
    }
}
