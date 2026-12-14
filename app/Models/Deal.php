<?php

/*
 * Deal model — the PHP side of one row in the "deals" table.
 * Flow: DealController asks this model for data → Eloquent writes the SQL → DealResource turns it into JSON.
 * Level 66 adds spatie/laravel-medialibrary: a deal can have photos attached (see the bottom of this file).
 * Module 9 adds relationships: a deal belongs to an airline (67), has many tags (70),
 * and level 73 logs every change with spatie/laravel-activitylog.
 */

namespace App\Models;

use App\Support\DealStats;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

// "implements HasMedia" + the InteractsWithMedia trait give every deal addMedia(), getMedia()… (level 66)
class Deal extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use LogsActivity; // level 73: created / updated / deleted are written to activity_log

    // Only these columns may be filled from a request (protects against "mass assignment").
    protected $fillable = ['title', 'price', 'active', 'airline_id']; // airline_id: the parent chosen in level 69

    // Level 83: the cached deal stats (App\Support\DealStats) must never go stale.
    // saved covers create + update; deleted covers delete. Putting the forget
    // HERE means every path (CRUD levels, import level 87, seeders) clears it -
    // no controller has to remember. This is the "observer" idea, inline.
    protected static function booted(): void
    {
        static::saved(fn () => DealStats::forget());
        static::deleted(fn () => DealStats::forget());
    }

    // Default values for NEW models. The database also has a default, but without this line
    // a freshly created deal would send "active": null in the JSON until it's reloaded.
    protected $attributes = ['active' => true];

    // Turn database values into proper PHP types (SQLite stores booleans as 0/1).
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'active' => 'boolean',
            'airline_id' => 'integer',
            'sort_order' => 'integer', // level 72 drag position (set by DealOrderController, not mass-assigned)
        ];
    }

    // The owner (level 51). null for the old sample "lab deals".
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Level 100: this deal's wishlist entry, if saved (hasOne, because
    // deal_favourites.deal_id is unique). $deal->favourite is null when unsaved.
    /** @return HasOne<DealFavourite, $this> */
    public function favourite(): HasOne
    {
        return $this->hasOne(DealFavourite::class);
    }

    // Level 67: belongsTo is the other side of Airline::deals() (hasMany).
    // $deal->airline runs: SELECT * FROM airlines WHERE id = deals.airline_id
    /** @return BelongsTo<Airline, $this> */
    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    // Level 70: many-to-many through the deal_tag pivot.
    // withPivot('is_featured') makes $tag->pivot->is_featured available in PHP and JSON.
    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withPivot('is_featured')->withTimestamps();
    }

    // Level 73: what spatie/laravel-activitylog records for every deal change.
    // logOnly = watch these columns; logOnlyDirty = skip saves that changed nothing watched
    // (so level 72 reordering sort_order does not spam the feed).
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'price', 'active', 'airline_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $event) => "Deal {$event}");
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
