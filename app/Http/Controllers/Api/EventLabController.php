<?php

/*
 * EventLabController (level 79) - create a deal, fire DealCreated, show what
 * the listener did. Notice what is NOT here: no log call, no notification code.
 * The listener (app/Listeners/LogDealCreated.php) owns those reactions.
 */

namespace App\Http\Controllers\Api;

use App\Events\DealCreated;
use App\Http\Controllers\Controller;
use App\Models\Deal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class EventLabController extends Controller
{
    // POST /api/event-lab/deal {title, price} -> deal + event + listener effects.
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1'],
        ]);

        $deal = Deal::create($validated);
        DealCreated::dispatch($deal); // level 79: announce it; listeners react

        return response()->json([
            'deal' => ['id' => $deal->id, 'title' => $deal->title, 'price' => $deal->price],
            'listener_effects' => [
                'Wrote a "DealCreated handled" line to storage/logs/laravel.log',
                'Wrote an activity_log row (see the list below)',
                'Notified admin@lab.test - check the level 78 bell',
            ],
        ], 201);
    }

    // GET /api/event-lab/handled -> the listener's activity rows, newest first.
    public function handled(): JsonResponse
    {
        $rows = Activity::query()
            ->where('description', 'DealCreated event handled')
            ->with('subject:id,title')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (Activity $activity) => [
                'id' => $activity->id,
                'deal_title' => $activity->subject?->title,
                'listener' => $activity->properties['listener'] ?? null,
                'created_at' => $activity->created_at?->toIso8601String(),
            ]);

        return response()->json(['handled' => $rows]);
    }
}
