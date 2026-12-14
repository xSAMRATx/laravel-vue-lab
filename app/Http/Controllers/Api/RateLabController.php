<?php

/*
 * RateLabController (level 84) - an endpoint you may call only 5 times a minute.
 * The limit itself is NOT here: AppServiceProvider names a limiter ("lab-demo")
 * and routes/api.php attaches it with ->middleware('throttle:lab-demo').
 * Laravel counts per IP in the cache; call 6 gets HTTP 429 + a Retry-After
 * header before this method ever runs. (Level 47 rate-limits login by hand
 * with the same RateLimiter; the middleware is the tidy way for APIs.)
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class RateLabController extends Controller
{
    // GET /api/rate-lab/ping (throttle:lab-demo)
    public function ping(): JsonResponse
    {
        // The X-RateLimit-Limit / X-RateLimit-Remaining headers are added by the
        // throttle middleware - Level84.vue reads "remaining" from them.
        return response()->json([
            'message' => 'Pong! That call counted against your 5-per-minute budget.',
            'limit' => 5,
            'at' => now()->toIso8601String(),
        ]);
    }
}
