<?php

/*
 * Deal model — the PHP side of one row in the "deals" table.
 * Flow: DealController asks this model for data → Eloquent writes the SQL → DealResource turns it into JSON.
 * Level 66 adds spatie/laravel-medialibrary: a deal can have photos attached (see the bottom of this file).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

// "implements HasMedia" + the InteractsWithMedia trait give every deal addMedia(), getMedia()… (level 66)
class Deal extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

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

    // Level 66: the named groups of files a deal can have. One model, many collections:
    // "photos" here, and a real app might add "documents" or a single-file "cover" next to it.
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
    }

    // Level 66: extra versions the package makes from every uploaded photo.
    // $media->getUrl('thumb') then points at the small copy; getUrl() is the original.
    // nonQueued() = make it right now, so the demo needs no queue worker. In a real app you
    // would queue conversions (module 10) so big uploads don't slow the request down.
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300) // height follows the shape; ->height(300) too would not mean "fit in a box"
            ->nonQueued();
    }
}
