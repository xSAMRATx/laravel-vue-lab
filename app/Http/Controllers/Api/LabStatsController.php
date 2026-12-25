<?php

/*
 * LabStatsController — an example of a GATE (level 51).
 * Flow: GET /api/lab-stats → Gate::authorize('see-lab-stats') → the closure in AppServiceProvider
 *       → false = 403.
 * Gate vs policy: a gate is ONE yes/no rule with a name, not tied to a model ("may see stats?").
 * A policy groups the rules for one model ("may edit THIS deal?").
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class LabStatsController extends Controller
{
    public function __invoke(): array
    {
        Gate::authorize('see-lab-stats');

        return [
            'users' => User::count(),
            'deals' => Deal::count(),
            'owned_deals' => Deal::whereNotNull('user_id')->count(),
        ];
    }
}
