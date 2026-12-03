<?php

/*
 * Web routes — the ONLY job here is to send the single page (resources/views/app.blade.php) for any URL.
 * Vue Router (resources/js/router.js) then decides which Vue page to show for that URL.
 * We skip /api (JSON routes), /element-flow (Flow Tracer screen), /telescope + /_debugbar (dev tools), /storage (files) and /up (health check).
 */

use Illuminate\Support\Facades\Route;

Route::view('/{any?}', 'app')->where('any', '^(?!(api|element-flow|telescope|_debugbar|storage|up)(/|$)).*$');
