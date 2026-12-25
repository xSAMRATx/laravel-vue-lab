<?php

/*
 * AuthController — register, log in, log out and "who am I?" for the Vue app (levels 46–48).
 * Flow (login): Vue gets the CSRF cookie (GET /sanctum/csrf-cookie) → POST /api/login → LoginRequest
 *       → Auth logs in → Laravel sends a session cookie → every next axios call sends it back
 *       → auth:sanctum routes know who you are.
 * No tokens are stored in the browser: the cookie is httpOnly, so JavaScript can't steal it.
 */

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    // POST /api/register → create the account and log in straight away (level 46)
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated()); // the password is hashed by the 'hashed' cast in User

        // New people get the "editor" role: they may create deals and change their own (levels 51–52).
        // Only if the demo roles exist (php artisan db:seed --class=AuthLabSeeder).
        if (Role::where('name', 'editor')->exists()) {
            $user->assignRole('editor');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate(); // new session id after login (stops "session fixation" attacks)

        return response()->json(['user' => $this->userData($user)], 201);
    }

    // POST /api/login (level 47)
    public function login(LoginRequest $request): array
    {
        $request->authenticate();          // checks the password + the rate limit (see LoginRequest)
        $request->session()->regenerate(); // same reason as above

        return ['user' => $this->userData($request->user())];
    }

    // POST /api/logout (level 47)
    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();      // throw away the session data
        $request->session()->regenerateToken(); // and get a fresh CSRF token

        return response()->noContent();
    }

    // GET /api/user → who is logged in? 401 when nobody (level 48)
    public function me(Request $request): array
    {
        return ['user' => $this->userData($request->user())];
    }

    // What the Vue app may know about a user. Never send the password hash!
    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames(),                          // e.g. ["editor"] (level 52)
            'permissions' => $user->getAllPermissions()->pluck('name'), // e.g. ["deals.create"] (level 53)
        ];
    }
}
