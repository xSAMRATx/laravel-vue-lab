<?php

/*
 * DealCreated (level 79) - an event: "this happened", nothing more.
 * Flow: EventLabController creates a deal -> DealCreated::dispatch($deal) ->
 *       every listener that type-hints this class runs (app/Listeners, found
 *       automatically - no registration list to maintain).
 * The controller does not know or care who listens. That is the point: later
 * you can add "send mail", "clear cache" listeners without touching it.
 */

namespace App\Events;

use App\Models\Deal;
use Illuminate\Foundation\Events\Dispatchable;

class DealCreated
{
    use Dispatchable; // gives us DealCreated::dispatch($deal)

    public function __construct(
        public Deal $deal,
        public string $source = 'level-79',
    ) {}
}
