<?php

namespace App\Http\Controllers;

use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;

/**
 * Remembers the interface language chosen by a user.
 *
 * The choice is stored twice on purpose: on the user row (so it survives a new
 * browser) and in the session (so the login page and guests keep it too).
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        if (! Locale::isSupported($locale)) {
            throw ValidationException::withMessages([
                'locale' => __('Unsupported language.'),
            ]);
        }

        $request->session()->put('locale', $locale);
        App::setLocale($locale);

        if ($user = $request->user()) {
            $user->forceFill(['locale' => $locale])->save();
        }

        return back(fallback: route('filament.admin.pages.dashboard'));
    }
}
