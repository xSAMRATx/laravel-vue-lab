<?php

/*
 * Web routes — the main job here is to send the single page (resources/views/app.blade.php) for any URL.
 * Vue Router (resources/js/router.js) then decides which Vue page to show for that URL.
 * We skip /api (JSON routes), /auth (Socialite), /sanctum (CSRF cookie), /element-flow (Flow Tracer screen),
 * /broadcasting (Echo channel auth, level 82), /telescope + /_debugbar (dev tools), /storage and /up.
 */

use App\Http\Controllers\Auth\SocialController;
use Illuminate\Support\Facades\Route;

// Level 55 (Socialite): full-page redirects to GitHub/Google and back. Must come BEFORE the catch-all below.
Route::get('/auth/{provider}/redirect', [SocialController::class, 'redirect'])->whereIn('provider', ['github', 'google']);
Route::get('/auth/{provider}/callback', [SocialController::class, 'callback'])->whereIn('provider', ['github', 'google']);

Route::view('/{any?}', 'app')->where('any', '^(?!(api|auth|sanctum|broadcasting|element-flow|telescope|_debugbar|storage|up)(/|$)).*$');
