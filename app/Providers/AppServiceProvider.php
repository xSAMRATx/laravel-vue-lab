<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Telescope (level 21) is a dev-only tool: only load it on your own PC (APP_ENV=local),
        // and only if it's installed (composer install --no-dev leaves it out).
        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    public function boot(): void
    {
        // By default API Resources wrap JSON in {"data": ...}. We turn that off so the
        // beginner levels get plain arrays/objects: [{...}, {...}] instead of {"data": [...]}.
        JsonResource::withoutWrapping();

        // A GATE (level 51): one named yes/no rule that isn't about a single model.
        // Here: only "lab staff" (emails ending in @lab.test) may see the stats. Used by LabStatsController.
        // (Fine for a demo. In a real app check a role or permission instead: anyone can type any email.)
        Gate::define('see-lab-stats', fn (User $user) => str_ends_with($user->email, '@lab.test'));
    }
}
