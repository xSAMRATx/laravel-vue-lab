<?php

/*
 * LogDealCreated (level 79) - a listener: it reacts to DealCreated.
 * Laravel finds it automatically because handle() type-hints the event class
 * (event discovery, on by default since Laravel 11). The explicit alternative
 * is ->withEvents(discover: [...]) / Event::listen(...) in bootstrap/app.php -
 * discovery wins here because there is nothing to keep in sync.
 * A listener that does slow work should implement ShouldQueue (level 74 again).
 */

namespace App\Listeners;

use App\Events\DealCreated;
use App\Models\User;
use App\Notifications\DealPriceAlert;
use Illuminate\Support\Facades\Log;

class LogDealCreated
{
    public function handle(DealCreated $event): void
    {
        $deal = $event->deal;

        // Effect 1: a log line (storage/logs/laravel.log).
        Log::info('DealCreated handled', ['deal_id' => $deal->id, 'title' => $deal->title]);

        // Effect 2: an activity_log row the level 79 page can show (level 73's table).
        activity()
            ->performedOn($deal)
            ->withProperties(['source' => $event->source, 'listener' => self::class])
            ->log('DealCreated event handled');

        // Effect 3: notify the demo admin, so the level 78 bell lights up too.
        User::where('email', 'admin@lab.test')->first()
            ?->notify(new DealPriceAlert($deal->title, $deal->price));
    }
}
