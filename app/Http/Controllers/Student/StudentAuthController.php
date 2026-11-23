<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Student logout. Login itself is a Livewire component
 * (`resources/views/livewire/siswa/auth`), because it is a form with live
 * validation; logout stays a plain POST route so it works without JavaScript
 * state.
 */
class StudentAuthController
{
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('siswa.login');
    }
}
