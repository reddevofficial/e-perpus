<?php

use App\Services\Student\StudentAccountService;
use App\Services\Student\StudentDashboardService;
use Tests\Support\IctAttendanceSchema;

/**
 * The student area (/siswa) is Indonesian-only: every screen reads from
 * lang/id/siswa.php.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    makeBookWithCopies(2, ['title' => 'Filosofi Teras']);
    activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID, 1);

    $this->student = app(StudentAccountService::class)->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID);
    $this->actingAs($this->student);
});

it('keeps the student translations complete', function () {
    $flatten = function (array $items, string $prefix = '') use (&$flatten): array {
        $values = [];

        foreach ($items as $key => $value) {
            if (is_array($value)) {
                $values += $flatten($value, $prefix.$key.'.');

                continue;
            }

            $values[$prefix.$key] = $value;
        }

        return $values;
    };

    $values = $flatten(require lang_path('id/siswa.php'));

    expect(array_filter($values))->toHaveCount(count($values));
});

it('renders the student pages in Indonesian', function () {
    $this->get(route('siswa.loans'))
        ->assertOk()
        ->assertSee('Buku saya')
        ->assertSee('Riwayat baca')      // sidebar
        ->assertSee('Profil &amp; pengaturan', false)
        ->assertDontSee('My books');

    $this->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee('Rekomendasi untukmu')
        ->assertSee('Paling sering dipinjam')
        ->assertDontSee('Recommended for you');
});

it('translates the student login page and the greeting', function () {
    expect(app(StudentDashboardService::class)->greeting())->toStartWith('Selamat');

    auth()->logout();

    $this->get(route('siswa.login'))
        ->assertOk()
        ->assertSee('Masuk area siswa')
        ->assertSee('Ingat saya di perangkat ini')
        ->assertDontSee('Student sign-in');
});
