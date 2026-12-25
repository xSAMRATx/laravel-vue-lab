<?php

/*
 * BroadcastLabController (levels 80-82) - send a LabMessage and report honestly
 * whether Reverb is even configured. Graceful degradation, like Socialite in
 * level 55: without a running Reverb server the page still works, because every
 * message is also kept in the cache and Vue polls it as a fallback. With Reverb
 * running, Echo delivers the same message instantly and Vue de-duplicates by id.
 */

namespace App\Http\Controllers\Api;

use App\Events\LabMessage;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class BroadcastLabController extends Controller
{
    private const CACHE_KEY = 'lab_broadcast_messages';

    // GET /api/broadcast-lab/status -> is broadcasting set up on this PC?
    public function status(): JsonResponse
    {
        $connection = config('broadcasting.default') ?? 'null'; // .env null parses as PHP null
        $reverb = config('broadcasting.connections.reverb');

        return response()->json([
            'connection' => $connection,
            'reverb_configured' => filled($reverb['key'] ?? null) && filled($reverb['options']['host'] ?? null),
            'reverb_host' => $reverb['options']['host'] ?? null,
            'reverb_port' => $reverb['options']['port'] ?? null,
        ]);
    }

    // POST /api/broadcast-lab/message {message, scope} -> broadcast + cache fallback.
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:255'],
            'scope' => ['required', 'in:public,private,presence'],
        ]);

        // Private and presence channels need a logged-in user (level 82).
        $user = $request->user();
        if ($validated['scope'] !== 'public' && ! $user) {
            return response()->json(['message' => 'Log in first - private and presence channels need a user.'], 401);
        }

        $event = new LabMessage(
            id: (string) Str::uuid(),
            message: $validated['message'],
            sender: $user->name ?? 'Guest', // ?? covers a null $user too
            scope: $validated['scope'],
            userId: $user?->id,
        );

        // Fallback first: the message is readable by polling even if Reverb is off.
        $this->remember($event);

        $broadcast = true;
        $error = null;
        try {
            broadcast($event); // levels 80-81: Reverb pushes it to subscribed browsers
        } catch (Throwable $e) {
            // Reverb not running / wrong keys: say so, never break the page.
            $broadcast = false;
            $error = 'Broadcast failed ('.$e->getMessage().'). Is `php artisan reverb:start` running? The polling fallback still delivered it.';
        }

        return response()->json([
            'message' => $event->broadcastWith(),
            'broadcast' => $broadcast,
            'connection' => config('broadcasting.default') ?? 'null',
            'error' => $error,
        ], 201);
    }

    // GET /api/broadcast-lab/messages?scope=public -> the polling fallback feed.
    public function messages(Request $request): JsonResponse
    {
        $scope = $request->validate(['scope' => ['sometimes', 'in:public,private,presence']])['scope'] ?? 'public';
        $user = $request->user();
        if ($scope !== 'public' && ! $user) {
            return response()->json(['message' => 'Log in first.'], 401);
        }

        $messages = collect(Cache::get(self::CACHE_KEY, []))
            ->where('scope', $scope)
            // Private feed: only my own messages, even in the fallback.
            ->when($scope === 'private', fn ($rows) => $rows->where('user_id', $user->id))
            ->map(fn (array $row) => collect($row)->except('user_id')->all())
            ->values();

        return response()->json(['messages' => $messages]);
    }

    // Keep the newest 20 messages in cache for the polling fallback.
    private function remember(LabMessage $event): void
    {
        $rows = Cache::get(self::CACHE_KEY, []);
        $rows[] = [...$event->broadcastWith(), 'user_id' => $event->userId];
        Cache::put(self::CACHE_KEY, array_slice($rows, -20), now()->addHour());
    }
}
