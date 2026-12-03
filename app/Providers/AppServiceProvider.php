<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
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
    }
}
