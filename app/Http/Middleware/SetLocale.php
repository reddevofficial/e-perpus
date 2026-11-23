<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the interface language before a page renders.
 *
 * Resolution order: the signed-in user's saved preference, then the session
 * (so a guest on the login page remembers the choice), then the configured
 * default. Unsupported values are ignored rather than trusted.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale
            ?? $request->session()->get('locale')
            ?? Locale::default();

        if (Locale::isSupported($locale)) {
            App::setLocale($locale);

            // Keep the session in sync so a guest keeps the language the
            // signed-in user chose, and vice versa.
            if ($request->hasSession() && $request->session()->get('locale') !== $locale) {
                $request->session()->put('locale', $locale);
            }
        }

        return $next($request);
    }
}
