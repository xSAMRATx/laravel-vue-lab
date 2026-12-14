<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        // Level 84: a NAMED rate limiter. routes/api.php attaches it to ONE demo
        // endpoint with ->middleware('throttle:lab-demo'); the rest of the lab is
        // not throttled. by(ip) = each visitor gets their own 5-per-minute budget
        // (in a real API you would usually limit by user id: ->by($request->user()?->id ?: $request->ip())).
        RateLimiter::for('lab-demo', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        // Level 91: who may open the Pulse dashboard (/pulse) IF it is ever enabled
        // on MySQL/PostgreSQL. Lab staff only, same idea as see-lab-stats above.
        // Guests and other users get 403 from Pulse's Authorize middleware.
        Gate::define('viewPulse', fn (User $user) => str_ends_with($user->email, '@lab.test'));
    }
}
