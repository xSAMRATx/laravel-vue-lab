<?php

/*
 * API routes — every URL here starts with /api and answers with JSON (no HTML).
 * Flow: Vue calls axios.get('/api/deals') → Laravel matches a line below → runs the controller method.
 * Tip: `php artisan route:list --path=api` shows them all.
 */

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AirlineController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\AuthLabStatusController;
use App\Http\Controllers\Api\BroadcastLabController;
use App\Http\Controllers\Api\CacheLabController;
use App\Http\Controllers\Api\ChartLabController;
use App\Http\Controllers\Api\ConsoleLabController;
use App\Http\Controllers\Api\DealController;
use App\Http\Controllers\Api\DealFileController;
use App\Http\Controllers\Api\DealMediaController;
use App\Http\Controllers\Api\DealOrderController;
use App\Http\Controllers\Api\DealTagController;
use App\Http\Controllers\Api\EventLabController;
use App\Http\Controllers\Api\FavouriteController;
use App\Http\Controllers\Api\LabStatsController;
use App\Http\Controllers\Api\LevelController;
use App\Http\Controllers\Api\MailLabController;
use App\Http\Controllers\Api\NotificationLabController;
use App\Http\Controllers\Api\OwnedDealController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\PulseLabController;
use App\Http\Controllers\Api\QueryBuilderTripController;
use App\Http\Controllers\Api\QueueLabController;
use App\Http\Controllers\Api\RateLabController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\ScoutTripController;
use App\Http\Controllers\Api\TripController;
use App\Http\Controllers\Api\UploadController;
use Illuminate\Support\Facades\Route;

// The level list for the Home page and every level page.
Route::get('/levels', [LevelController::class, 'index']);

// Progress: which levels are done. Open to guests on purpose: the lab runs on your own PC,
// so you can learn levels 1–44 without logging in.
Route::get('/progress', [ProgressController::class, 'index']);
Route::post('/progress/{level}', [ProgressController::class, 'store'])->whereNumber('level');
Route::delete('/progress/{level}', [ProgressController::class, 'destroy'])->whereNumber('level');

// Deals CRUD (module 2). apiResource creates 5 routes in one line:
// GET /deals (index), POST /deals (store), GET /deals/{deal} (show), PUT /deals/{deal} (update), DELETE /deals/{deal} (destroy)
Route::apiResource('deals', DealController::class);

// ---------- Module 7: real-world lists (read-only, open to guests) ----------
Route::get('/trips', [TripController::class, 'index']);                   // levels 56–59: page, search, filters, sort
Route::get('/qb/trips', [QueryBuilderTripController::class, 'index']);    // level 60: spatie/laravel-query-builder
Route::get('/scout/trips', [ScoutTripController::class, 'index']);        // level 61: Laravel Scout (database driver)

// ---------- Module 8: file uploads and images (open like levels 1–44, throttled) ----------
// Files land on the "public" disk; run `php artisan storage:link` once so their URLs open.
Route::post('/uploads', [UploadController::class, 'store'])->middleware('throttle:30,1');              // level 62 (+ 63 preview)
Route::post('/uploads/validated', [UploadController::class, 'storeValidated'])->middleware('throttle:30,1'); // level 64: FormRequest rules
Route::post('/uploads/thumbnail', [UploadController::class, 'storeThumbnail'])->middleware('throttle:30,1'); // level 65: Intervention Image
Route::delete('/uploads', [UploadController::class, 'destroy']);                                       // cleanup for levels 62–65
Route::get('/deals/{deal}/media', [DealMediaController::class, 'index']);                              // level 66: medialibrary
Route::post('/deals/{deal}/media', [DealMediaController::class, 'store'])->middleware('throttle:30,1');
Route::delete('/deals/{deal}/media/{media}', [DealMediaController::class, 'destroy'])->whereNumber('media');

// ---------- Module 9: relationships (open like levels 1–44, lab deals only) ----------
Route::get('/airlines', [AirlineController::class, 'index']);                    // level 67: airline has many deals (+ 69 select)
Route::get('/eager-loading-demo', [AirlineController::class, 'eagerDemo']);      // level 68: lazy N+1 vs with(), query counts
Route::get('/relationship-counts', [AirlineController::class, 'counts']);        // level 71: withCount, sorted by count
Route::get('/deals/{deal}/tags', [DealTagController::class, 'index']);           // level 70: deal + tags + pivot data
Route::put('/deals/{deal}/tags', [DealTagController::class, 'update']);          // level 70: sync() attach/detach/pivot
Route::get('/deal-order', [DealOrderController::class, 'index']);                // level 72: deals in saved drag order
Route::put('/deal-order', [DealOrderController::class, 'update']);               // level 72: save the new order
Route::get('/activities', [ActivityController::class, 'index']);                 // level 73: who changed what

// ---------- Module 10: queues, mail, notifications, events, real-time ----------
// Open like levels 1-44 where the demo is harmless on your own PC; reading your
// notifications still needs login (they belong to a user).
Route::post('/queue/report', [QueueLabController::class, 'store'])->middleware('throttle:30,1'); // level 74: dispatch
Route::get('/queue/runs', [QueueLabController::class, 'index']);                                  // level 75: status board
Route::get('/queue/runs/{jobRun}', [QueueLabController::class, 'show'])->whereNumber('jobRun');
Route::get('/mail/status', [MailLabController::class, 'status']);                                 // level 76
Route::post('/mail/demo', [MailLabController::class, 'store'])->middleware('throttle:10,1');      // level 76: queued mail
Route::post('/notifications/demo', [NotificationLabController::class, 'demo'])->middleware('throttle:30,1'); // level 77
Route::post('/event-lab/deal', [EventLabController::class, 'store'])->middleware('throttle:30,1');            // level 79
Route::get('/event-lab/handled', [EventLabController::class, 'handled']);
Route::get('/broadcast-lab/status', [BroadcastLabController::class, 'status']);                   // levels 80-82
Route::get('/broadcast-lab/messages', [BroadcastLabController::class, 'messages']);               // polling fallback
Route::post('/broadcast-lab/message', [BroadcastLabController::class, 'store'])->middleware('throttle:60,1');

// ---------- Module 11: cache, scheduler, exports and UI extras ----------
// Downloads (86, 88) are plain <a href> links in Vue; only the import uploads a file.
Route::get('/cache-lab/stats', [CacheLabController::class, 'index']);                    // level 83: hit/miss + ms
Route::delete('/cache-lab/stats', [CacheLabController::class, 'destroy']);               // level 83: manual clear
Route::get('/rate-lab/ping', [RateLabController::class, 'ping'])->middleware('throttle:lab-demo'); // level 84: 5/min, then 429
Route::get('/console-lab/status', [ConsoleLabController::class, 'status']);              // level 85: last command run
Route::post('/console-lab/run', [ConsoleLabController::class, 'run'])->middleware('throttle:10,1'); // level 85
Route::get('/deals-export/xlsx', [DealFileController::class, 'exportXlsx']);             // level 86
Route::get('/deals-export/csv', [DealFileController::class, 'exportCsv']);               // level 86
Route::get('/deals-import/sample', [DealFileController::class, 'sample']);               // level 87: sample CSV
Route::post('/deals-import', [DealFileController::class, 'import'])->middleware('throttle:10,1'); // level 87
Route::get('/deals-pdf', [DealFileController::class, 'pdf']);                            // level 88 (?stream=1 to view)
Route::get('/chart-lab/deals', [ChartLabController::class, 'deals']);                    // level 89: aggregates
Route::get('/pulse-lab/status', [PulseLabController::class, 'status']);                  // level 91: honest status

// ---------- Module 12: the level-100 final project (deal wishlist) ----------
// Open like progress: one shared lab wishlist, no login needed on your own PC.
Route::get('/favourites', [FavouriteController::class, 'index']);            // level 100: my saved deals
Route::post('/favourites', [FavouriteController::class, 'store']);           // level 100: save one (+ optional note)
Route::delete('/favourites/{deal}', [FavouriteController::class, 'destroy']); // level 100: unsave

// ---------- Module 6: login, roles and permissions ----------

// What is set up on this PC (demo users? Socialite keys?) — the auth levels read this.
Route::get('/auth-lab/status', AuthLabStatusController::class);
Route::get('/roles', [RoleController::class, 'roles']); // level 52: which role has which permissions

// Register and log in (levels 46–47). Wrong passwords are rate-limited inside LoginRequest.
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1'); // max 10 sign-ups a minute per IP
Route::post('/login', [AuthController::class, 'login']);

// Logged-in users only (level 49). auth:sanctum = "is there a valid session cookie (or token)?"
// No → 401 Unauthenticated, and the controller never runs.
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);          // level 48: who am I?
    Route::post('/logout', [AuthController::class, 'logout']);   // level 47

    Route::apiResource('owned-deals', OwnedDealController::class) // level 51: policies decide per deal
        ->parameters(['owned-deals' => 'deal'])                   // so the controller gets Deal $deal
        ->except('show');

    Route::get('/lab-stats', LabStatsController::class);          // level 51: a gate

    // Levels 77-78: my notifications and the bell (mark one / mark all read).
    Route::get('/notifications', [NotificationLabController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationLabController::class, 'readAll']);
    Route::post('/notifications/{id}/read', [NotificationLabController::class, 'read']);

    // level 52: a whole route protected by a spatie permission → 403 for everyone without it
    Route::get('/users', [RoleController::class, 'users'])->middleware('permission:users.view');
});
