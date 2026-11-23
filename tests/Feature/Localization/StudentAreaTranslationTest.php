<?php

use App\Services\Student\StudentAccountService;
use App\Services\Student\StudentDashboardService;
use Tests\Support\IctAttendanceSchema;

/**
 * The student area (/siswa) is bilingual too: every screen reads from
 * lang/{id,en}/siswa.php, so switching the language on the profile page really
 * changes the copy — not only the panel.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    makeBookWithCopies(2, ['title' => 'Filosofi Teras']);
    activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID, 1);

    $this->student = app(StudentAccountService::class)->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID);
    $this->actingAs($this->student);
});

it('keeps the student translations key-for-key in sync', function () {
    $en = require lang_path('en/siswa.php');
    $id = require lang_path('id/siswa.php');

    $flatten = function (array $items, string $prefix = '') use (&$flatten): array {
        $keys = [];

        foreach ($items as $key => $value) {
            $keys[] = is_array($value) ? $flatten($value, $prefix.$key.'.') : $prefix.$key;
        }

        return $keys;
    };

    expect($flatten($id))->toBe($flatten($en));
});

it('switches the student area to English', function () {
    $this->get(route('locale.update', 'en'))->assertRedirect();

    $this->get(route('siswa.loans'))
        ->assertOk()
        ->assertSee('My books')
        ->assertSee('Reading history')      // sidebar
        ->assertSee('Profile &amp; settings', false)
        ->assertDontSee('Buku saya')
        ->assertDontSee('Riwayat baca');

    $this->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee('Recommended for you')
        ->assertSee('Popular books')
        ->assertDontSee('Rekomendasi untukmu');
});

it('switches the student area back to Indonesian', function () {
    $this->get(route('locale.update', 'en'));
    $this->get(route('locale.update', 'id'))->assertRedirect();

    $this->get(route('siswa.loans'))
        ->assertOk()
        ->assertSee('Buku saya')
        ->assertSee('Riwayat baca')
        ->assertDontSee('My books');
});

it('translates the student login page and the greeting', function () {
    app()->setLocale('en');

    expect(app(StudentDashboardService::class)->greeting())->toStartWith('Good');

    auth()->logout();
    $this->get(route('locale.update', 'en'))->assertRedirect();

    $this->get(route('siswa.login'))
        ->assertOk()
        ->assertSee('Student sign-in')
        ->assertSee('Remember me on this device')
        ->assertDontSee('Masuk area siswa');
});
