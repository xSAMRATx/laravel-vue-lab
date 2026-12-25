<?php

/*
 * AuthLabStatusController — tells the auth levels what is set up on THIS PC.
 * Flow: auth level pages → GET /api/auth-lab/status → { demoUsers: true/false, social: { github, google } }
 *       → the page shows a friendly "run this command" or "add keys to try" message instead of failing.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;

class AuthLabStatusController extends Controller
{
    public function __invoke(): array
    {
        return [
            'demoUsers' => User::where('email', 'admin@lab.test')->exists(),
            // true only when BOTH id and secret are in .env (the secret itself is never sent)
            'social' => [
                'github' => filled(config('services.github.client_id')) && filled(config('services.github.client_secret')),
                'google' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            ],
        ];
    }
}
