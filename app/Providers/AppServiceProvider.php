<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Settings\SettingsService;
use App\Services\Student\StudentPhotoService;
use App\Support\Locale;
use App\Support\Roles;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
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

        // A user's saved interface language is dropped into the session on login,
        // so the choice follows the account to any device without the locale
        // middleware needing access to the freshly authenticated user.
        Event::listen(Login::class, function (Login $event): void {
            $locale = $event->user->locale ?? null;

            if (Locale::isSupported($locale) && request()->hasSession()) {
                request()->session()->put('locale', $locale);
            }
        });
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
