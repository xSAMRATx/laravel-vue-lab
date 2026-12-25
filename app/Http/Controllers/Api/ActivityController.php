<?php

/*
 * ActivityController — the "who changed what" feed (level 73, spatie/laravel-activitylog).
 * Flow: any deal create/update/delete (levels 13–16, 69, 70, 73…) writes an activity_log
 * row via the LogsActivity trait on Deal → GET /api/activities reads the newest 50 back.
 * The causer is the logged-in user; guests show as null and Vue prints "Guest".
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use Illuminate\Http\JsonResponse;
use Spatie\Activitylog\Models\Activity;

class ActivityController extends Controller
{
    // GET /api/activities → newest first, with old → new values for the timeline.
    public function index(): JsonResponse
    {
        $activities = Activity::query()
            ->where('subject_type', Deal::class)
            ->with(['causer:id,name', 'subject:id,title']) // eager load (level 68!) — no N+1 here
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (Activity $activity) => [
                'id' => $activity->id,
                'event' => $activity->event,               // created / updated / deleted / null (manual log)
                'description' => $activity->description,   // e.g. "Deal updated"
                'causer' => $activity->causer?->name,      // null = a guest did it
                // The deal may be deleted by now; its last title is still in the properties.
                'deal_title' => $activity->subject->title ?? $activity->properties['old']['title'] ?? $activity->properties['attributes']['title'] ?? null,
                'changes' => $this->changes($activity),
                'tags' => $activity->properties['tags'] ?? null, // from the manual level 70 log
                'created_at' => $activity->created_at?->toIso8601String(),
            ]);

        return response()->json(['activities' => $activities]);
    }

    // Turn {attributes: {price: 30000}, old: {price: 32000}} into a list Vue can loop:
    // [{field: "price", old: 32000, new: 30000}]
    private function changes(Activity $activity): array
    {
        $new = $activity->properties['attributes'] ?? [];
        $old = $activity->properties['old'] ?? [];

        return collect($new)
            ->map(fn ($value, $field) => ['field' => $field, 'old' => $old[$field] ?? null, 'new' => $value])
            ->values()
            ->all();
    }
}
