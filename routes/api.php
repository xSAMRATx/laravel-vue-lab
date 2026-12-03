<?php

/*
 * API routes — every URL here starts with /api and answers with JSON (no HTML).
 * Flow: Vue calls axios.get('/api/deals') → Laravel matches a line below → runs the controller method.
 * Tip: `php artisan route:list --path=api` shows them all.
 */

use App\Http\Controllers\Api\DealController;
use App\Http\Controllers\Api\LevelController;
use App\Http\Controllers\Api\ProgressController;
use Illuminate\Support\Facades\Route;

// The level list for the Home page and every level page.
Route::get('/levels', [LevelController::class, 'index']);

// Progress: which levels are done.
Route::get('/progress', [ProgressController::class, 'index']);
Route::post('/progress/{level}', [ProgressController::class, 'store'])->whereNumber('level');
Route::delete('/progress/{level}', [ProgressController::class, 'destroy'])->whereNumber('level');

// Deals CRUD (module 2). apiResource creates 5 routes in one line:
// GET /deals (index), POST /deals (store), GET /deals/{deal} (show), PUT /deals/{deal} (update), DELETE /deals/{deal} (destroy)
Route::apiResource('deals', DealController::class);
