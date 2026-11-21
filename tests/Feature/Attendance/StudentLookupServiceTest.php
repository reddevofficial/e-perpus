<?php

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Services\Student\StudentLookupService;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => setUpAttendanceDatabase());

it('normalises student identity from the attendance database', function () {
    $student = app(StudentLookupService::class)->findByUuid(attendanceUuid('active'));

    expect($student->uuid)->toBe(attendanceUuid('active'))
        ->and($student->name)->toBe('Ayu Lestari')
        ->and($student->studentNumber)->toBe('0051234561')
        ->and($student->className)->toBe('XI PPLG A')
        ->and($student->isActive)->toBeTrue();
});

it('normalises a UUID that uses uppercase characters', function () {
    $student = app(StudentLookupService::class)->findByUuid(strtoupper(attendanceUuid('active')));

    expect($student->uuid)->toBe(attendanceUuid('active'));
});

it('rejects a malformed UUID', function () {
    app(StudentLookupService::class)->findByUuid('not-a-uuid');
})->throws(StudentNotFoundException::class);

it('rejects an unknown but well formed UUID', function () {
    app(StudentLookupService::class)->findByUuid(attendanceUuid('unknown'));
})->throws(StudentNotFoundException::class);

it('rejects inactive students', function () {
    app(StudentLookupService::class)->findByUuid(attendanceUuid('inactive'));
})->throws(StudentInactiveException::class);

it('fails closed when the attendance database is unreachable', function () {
    config(['database.connections.absensi.database' => 'e_perpus_missing_attendance_db']);
    DB::purge('absensi');

    expect(fn () => app(StudentLookupService::class)->findByUuid(attendanceUuid('active')))
        ->toThrow(AttendanceDatabaseUnavailableException::class);
});

it('reports attendance database availability', function () {
    expect(app(StudentLookupService::class)->isAvailable())->toBeTrue();

    config(['database.connections.absensi.database' => 'e_perpus_missing_attendance_db']);
    DB::purge('absensi');

    expect(app(StudentLookupService::class)->isAvailable())->toBeFalse();
});

it('never returns an inactive student as valid', function () {
    expect(app(StudentLookupService::class)->findOrNull(attendanceUuid('inactive')))
        ->not->toBeNull()
        ->isActive->toBeFalse();
});
