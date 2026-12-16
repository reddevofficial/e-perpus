<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Settings\SettingsService;
use App\Services\Student\StudentPhotoService;
use App\Support\Roles;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        // One instance per request so the header chip and the profile page share
        // the memoised photo lookup.
        $this->app->singleton(StudentPhotoService::class);
    }

    public function boot(): void
    {
        // Administrators are explicit superusers; librarians are constrained by
        // the granular permissions attached to their role.
        Gate::before(function (User $user, string $ability) {
            return $user->hasRole(Roles::Administrator) ? true : null;
        });

        // The school identity can be edited at runtime (Admin > Settings). Views
        // read config('library.*'), so stored values override the .env defaults.
        $this->applyStoredLibraryIdentity();
    }

    /**
     * Keep config('library.name|school|tagline') in sync with the settings table
     * without a database round-trip per request (SettingsService caches values).
     */
    protected function applyStoredLibraryIdentity(): void
    {
        try {
            $settings = app(SettingsService::class);
        } catch (\Throwable) {
            return;
        }

        foreach (['library.name', 'library.school', 'library.tagline'] as $key) {
            try {
                $value = $settings->get($key);
            } catch (\Throwable) {
                return; // settings table not migrated yet
            }

            if (is_string($value) && trim($value) !== '') {
                config([$key => $value]);
            }
        }
    }
}
