<?php

/*
 * Deal model — the PHP side of one row in the "deals" table.
 * Flow: DealController asks this model for data → Eloquent writes the SQL → DealResource turns it into JSON.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deal extends Model
{
    use HasFactory;

    // Only these columns may be filled from a request (protects against "mass assignment").
    protected $fillable = ['title', 'price', 'active'];

    // Default values for NEW models. The database also has a default, but without this line
    // a freshly created deal would send "active": null in the JSON until it's reloaded.
    protected $attributes = ['active' => true];

    // Turn database values into proper PHP types (SQLite stores booleans as 0/1).
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'active' => 'boolean',
        ];
    }

    // The owner (level 51). null for the old sample "lab deals".
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
