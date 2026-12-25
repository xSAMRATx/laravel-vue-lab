<?php

/*
 * NotificationLabController (levels 77-78) - create database notifications and
 * serve the bell. The demo endpoint is open like levels 1-44: it notifies YOU
 * when logged in, otherwise the seeded admin@lab.test, and says who got it -
 * so log in as admin (level 47) and the level 78 bell shows it. Reading and
 * marking read always need login: notifications belong to a user.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\User;
use App\Notifications\DealPriceAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationLabController extends Controller
{
    // POST /api/notifications/demo -> one price-alert notification for the target user.
    public function demo(Request $request): JsonResponse
    {
        $target = $request->user() ?? User::where('email', 'admin@lab.test')->first();
        if (! $target) {
            return response()->json([
                'message' => 'No demo user yet. Run: php artisan db:seed --class=AuthLabSeeder',
            ], 422);
        }

        $deal = Deal::query()->whereNull('user_id')->orderBy('price')->firstOrFail();
        $target->notify(new DealPriceAlert($deal->title, $deal->price)); // level 77

        return response()->json([
            'notified' => $target->email,
            'unread' => $target->unreadNotifications()->count(),
            'hint' => $request->user()
                ? 'That is you - open the bell in level 78.'
                : 'Log in as admin@lab.test (password: password) and open the bell in level 78.',
        ], 201);
    }

    // GET /api/notifications -> my newest 20 + unread count (auth:sanctum route).
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'notifications' => $user->notifications()->limit(20)->get()->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Notification',
                'message' => $n->data['message'] ?? '',
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at?->toIso8601String(),
            ]),
        ]);
    }

    // POST /api/notifications/{id}/read -> mark ONE of mine read (never someone else's:
    // the query starts from $request->user(), so a foreign id simply 404s).
    public function read(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return response()->json(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    // POST /api/notifications/read-all -> mark all of mine read.
    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['unread' => 0]);
    }
}
