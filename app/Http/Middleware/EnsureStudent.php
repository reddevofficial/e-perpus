<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the student self-service area (/siswa).
 *
 * Staff accounts are rejected here on purpose: the student pages only ever
 * show data belonging to the signed-in student, and staff already have the
 * admin panel.
 */
class EnsureStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('siswa.login'));
        }

        if (! $user->is_active || ! $user->isStudent()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(403, 'This area is for student accounts only.');
        }

        return $next($request);
    }
}
