<?php

/*
 * AuthLabSeeder — demo roles, permissions and 3 users for module 6 (levels 45–55).
 * Run it any time, it never deletes anything and never touches your level progress:
 *     php artisan db:seed --class=AuthLabSeeder
 *
 * Demo logins (LAB ONLY — never use these passwords in a real app):
 *     admin@lab.test  / password   → role admin  (everything)
 *     editor@lab.test / password   → role editor (create deals, edit/delete only their own)
 *     viewer@lab.test / password   → role viewer (read only)
 */

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AuthLabSeeder extends Seeder
{
    public function run(): void
    {
        // spatie caches permissions; clear it so new ones are seen right away
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1) Permissions = single actions. findOrCreate = safe to run twice.
        foreach (['deals.create', 'deals.edit-any', 'deals.delete-any', 'users.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // 2) Roles = named groups of permissions. syncPermissions = "exactly these".
        Role::findOrCreate('admin', 'web')->syncPermissions(['deals.create', 'deals.edit-any', 'deals.delete-any', 'users.view']);
        Role::findOrCreate('editor', 'web')->syncPermissions(['deals.create']);
        Role::findOrCreate('viewer', 'web')->syncPermissions([]);

        // 3) One demo user per role, each owning one deal (for the policy levels).
        $people = [
            'admin' => ['name' => 'Admin Lab', 'deal' => 'Admin\'s deal: Dhaka → Singapore', 'price' => 45000],
            'editor' => ['name' => 'Editor Lab', 'deal' => 'Editor\'s deal: Dhaka → Delhi', 'price' => 18000],
            'viewer' => ['name' => 'Viewer Lab', 'deal' => 'Viewer\'s deal: Dhaka → Chattogram', 'price' => 4500],
        ];

        foreach ($people as $role => $person) {
            $user = User::firstOrCreate(
                ['email' => "{$role}@lab.test"],
                ['name' => $person['name'], 'password' => 'password', 'email_verified_at' => now()],
            );
            $user->syncRoles([$role]);

            $user->deals()->firstOrCreate(['title' => $person['deal']], ['price' => $person['price']]);
        }
    }
}
