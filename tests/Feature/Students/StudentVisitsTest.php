<?php

use App\Models\Visit;
use Illuminate\Support\Str;
use Tests\Support\IctAttendanceSchema;

beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    $this->travelTo(now()->setDate(2026, 12, 17)->setTime(9, 5));
    $this->actingAs(studentPortalUser());
});

it('lists the own visits newest first with arrival time and purpose', function () {
    $own = ['student_uuid' => IctAttendanceSchema::ACTIVE_UUID];
    Visit::factory()->on(now()->subMonth())->create($own);
    Visit::factory()->borrowing()->create($own);

    $this->get(route('siswa.visits'))
        ->assertOk()
        ->assertSee(['2 total kunjungan', '1 bulan ini'])
        ->assertSeeInOrder([
            'Kamis, 17 Desember 2026', '09:05', 'Meminjam',
            'Selasa, 17 November 2026', '09:05', 'Berkunjung',
        ]);
});

it('never shows the visits of another student', function () {
    Visit::factory()->create(['student_uuid' => (string) Str::uuid()]);

    $this->get(route('siswa.visits'))
        ->assertOk()
        ->assertSee('Belum ada kunjungan')
        ->assertSee('0 total kunjungan')
        ->assertDontSee('17 Desember 2026');
});

it('pages through a long history', function () {
    foreach (range(0, 10) as $days) {
        Visit::factory()->on(now()->subDays($days))->create(['student_uuid' => IctAttendanceSchema::ACTIVE_UUID]);
    }

    $this->get(route('siswa.visits'))->assertSee('08 Desember 2026')->assertDontSee('07 Desember 2026');
    $this->get(route('siswa.visits', ['page' => 2]))->assertSee('07 Desember 2026')->assertDontSee('08 Desember 2026');
});

it('needs a signed-in student', function () {
    auth()->logout();

    $this->get(route('siswa.visits'))->assertRedirect(route('siswa.login'));
});
