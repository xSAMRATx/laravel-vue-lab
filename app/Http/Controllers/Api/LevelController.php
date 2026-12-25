<?php

/*
 * LevelController — sends the list of all levels (from resources/levels/levels.json) to Vue.
 * Flow: Home page / level page → GET /api/levels → here → App\Support\Levels reads the JSON → JSON to Vue.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Levels;

class LevelController extends Controller
{
    // GET /api/levels → modules + all 100 levels (built ones include their "How this works" files).
    public function index(): array
    {
        return [
            'modules' => Levels::modules(),
            'levels' => Levels::all(),
        ];
    }
}
