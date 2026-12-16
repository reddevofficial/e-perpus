<?php

use App\Enums\BookCopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\User;
use App\Services\Student\StudentAccountService;
use App\Services\Student\StudentLookupService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Student login (/siswa/login).
 *
 * Students sign in with the NIPD read from the attendance database and their
 * date of birth as password (yyyymmdd, created by
 * `php artisan library:student-account`). Staff accounts are rejected here:
 * the student area only ever shows one student's own data.
 */
new #[Layout('livewire.siswa.layouts.guest')] class extends Component
{
    /** Bcrypt hash used when no account matches, so a missing NIPD and a wrong password cost the same time. */
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    /** Tries per NIPD within the window below; a birth date is easy to guess. */
    private const MAX_ATTEMPTS = 5;

    private const ATTEMPT_WINDOW_SECONDS = 60;

    #[Validate('required|string|max:30')]
    public string $nipd = '';

    #[Validate('required|string|max:64')]
    public string $password = '';

    public bool $remember = false;

    public function mount(): void
    {
        $user = Auth::user();

        if ($user && $user->is_active && $user->isStudent()) {
            $this->redirectRoute('siswa.dashboard', navigate: true);
        }
    }

    public function login(): void
    {
        $this->validate();

        $nipd = trim($this->nipd);

        /** @var User|null $user */
        $user = User::query()->where('nipd', $nipd)->first();

        // Keyed on the stored NIPD, because the database also matches spellings
        // that differ from what was typed. The limit is per student, not per
        // address: a whole classroom shares one.
        $throttleKey = 'student-login:'.mb_strtolower($user->nipd ?? $nipd);
        $this->ensureIsNotRateLimited($throttleKey);

        // A student added to the attendance database a minute ago has no account
        // yet: create it on the spot so nobody has to run a command first.
        if (! $user) {
            $user = $this->provisionFromAttendance($nipd);
        }

        $passwordMatches = Hash::check($this->password, $user->password ?? self::DUMMY_HASH);

        if (! $user || ! $passwordMatches) {
            $this->reset('password');

            throw ValidationException::withMessages([
                'nipd' => __('siswa.login.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $this->remember);
        session()->regenerate();

        if (! $user->is_active || ! $user->isStudent()) {
            Auth::guard('web')->logout();
            session()->invalidate();
            session()->regenerateToken();

            throw ValidationException::withMessages([
                'nipd' => __('siswa.login.inactive'),
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        $this->redirectRoute('siswa.dashboard', navigate: true);
    }

    /**
     * The try is counted before the password is checked, so requests sent at the
     * same moment cannot slip past the limit together.
     */
    private function ensureIsNotRateLimited(string $throttleKey): void
    {
        if (RateLimiter::hit($throttleKey, self::ATTEMPT_WINDOW_SECONDS) <= self::MAX_ATTEMPTS) {
            return;
        }

        $this->reset('password');

        throw ValidationException::withMessages([
            'nipd' => __('siswa.login.throttled', ['seconds' => max(1, RateLimiter::availableIn($throttleKey))]),
        ]);
    }

    /**
     * Build the account of a student who exists in the attendance database but
     * not yet in E-Perpus. Any failure is swallowed so the visitor only ever sees
     * the generic "wrong NIPD or password" message.
     */
    private function provisionFromAttendance(string $nipd): ?User
    {
        if (! (bool) config('library.students.auto_provision', true)) {
            return null;
        }

        try {
            $student = app(StudentLookupService::class)->findByNipd($nipd);

            if (! $student || ! $student->isActive) {
                return null;
            }

            return app(StudentAccountService::class)->provision($student);
        } catch (Throwable $e) {
            Log::warning('On-demand student account provisioning failed', [
                'nipd' => $nipd,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Real catalogue figures shown on the brand panel; zeroes when the library
     * is still empty (or the database is not reachable), never mock numbers.
     *
     * @return array{titles: int, copies: int}
     */
    public function with(): array
    {
        try {
            return [
                'titles' => Book::query()->count(),
                'copies' => BookCopy::query()->where('status', BookCopyStatus::Available)->count(),
            ];
        } catch (Throwable) {
            return ['titles' => 0, 'copies' => 0];
        }
    }
};
