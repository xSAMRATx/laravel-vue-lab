<?php

/*
 * RoleController — read-only look at spatie/laravel-permission data (level 52).
 * Flow: GET /api/roles → spatie's Role model → [{ name: "admin", permissions: ["deals.create", …] }, …]
 *       GET /api/users → only with the "users.view" permission (middleware in routes/api.php) → 403 otherwise.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    // Which role has which permissions (so the level can draw the table).
    public function roles(): Collection
    {
        return Role::with('permissions')->orderBy('id')->get()
            ->map(fn (Role $role) => [
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name'),
            ]);
    }

    // Everyone and their roles. Reached only by users with "users.view" (admin).
    public function users(): Collection
    {
        return User::with('roles')->orderBy('id')->get()
            ->map(fn (User $user) => [
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name'),
            ]);
    }
}
