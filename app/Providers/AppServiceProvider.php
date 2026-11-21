<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Settings\SettingsService;
use App\Support\Roles;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        // Administrators are explicit superusers; librarians are constrained by
        // the granular permissions attached to their role.
        Gate::before(function (User $user, string $ability) {
            return $user->hasRole(Roles::Administrator) ? true : null;
        });

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('scanner-pairing', function (Request $request) {
            return Limit::perMinute((int) config('library.scanner.pairing_attempts_per_minute', 5))
                ->by($request->ip());
        });

        RateLimiter::for('scanner-scan', function (Request $request) {
            $deviceId = $request->session()->get('scanner_device_id', 'guest');

            return Limit::perMinute((int) config('library.scanner.scans_per_minute', 20))
                ->by($deviceId.'|'.$request->ip());
        });
    }
}
