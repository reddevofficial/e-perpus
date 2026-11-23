<?php

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Reports\ReportExportController;
use App\Http\Controllers\Student\StudentAuthController;
use Illuminate\Support\Facades\Route;

// The public entry point is the student area: opening the site leads students
// straight to their login, and signed-in students to their dashboard.
Route::get('/', function () {
    $user = auth()->user();

    return $user && $user->isStudent()
        ? redirect()->route('siswa.dashboard')
        : redirect()->route('siswa.login');
})->name('home');

/*
|--------------------------------------------------------------------------
| Student area (/siswa)
|--------------------------------------------------------------------------
| Livewire full-page components (multi-file components under
| resources/views/livewire/siswa) styled with Tailwind + Alpine.js. Separate
| from the Filament staff panel; every component scopes its queries to the
| signed-in student's attendance UUID and EnsureStudent rejects staff or
| inactive accounts.
*/
Route::prefix('siswa')->name('siswa.')->group(function (): void {
    Route::livewire('login', 'siswa.login')->name('login');

    Route::middleware('student.area')->group(function (): void {
        Route::livewire('/', 'siswa.dashboard')->name('dashboard');
        Route::livewire('pinjaman', 'siswa.loans')->name('loans');
        Route::livewire('riwayat', 'siswa.history')->name('history');
        Route::livewire('bookmark', 'siswa.bookmarks')->name('bookmarks');
        Route::livewire('progres', 'siswa.progress')->name('progress');
        Route::livewire('notifikasi', 'siswa.notifications')->name('notifications');
        Route::livewire('profil', 'siswa.profile')->name('profile');
        Route::livewire('buku', 'siswa.books')->name('books');
        Route::livewire('buku/{book}', 'siswa.book')->name('books.show');

        Route::post('logout', [StudentAuthController::class, 'destroy'])->name('logout');
    });
});

Route::get('/petugas/reports/export/{report}', ReportExportController::class)
    ->middleware('auth')
    ->name('reports.export');

/*
|--------------------------------------------------------------------------
| Interface language
|--------------------------------------------------------------------------
| A plain link, so it works from the Filament panel, the student portal and the
| login pages without JavaScript. Unsupported codes are rejected with a
| validation error instead of being passed to the translator.
*/
Route::get('/locale/{locale}', LocaleController::class)
    ->middleware('web')
    ->name('locale.update');
