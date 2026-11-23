<?php

use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StudentAccountSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Support\IctAttendanceSchema;

/**
 * `migrate:fresh --seed` empties `users`, which used to throw away every account
 * that had been provisioned from the attendance database. The seeder rebuilds
 * them from that read-only source.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    $this->seed(RolePermissionSeeder::class);
});

it('recreates the student accounts from the attendance database', function () {
    expect(User::query()->whereNotNull('student_uuid')->count())->toBe(0);

    $this->seed(StudentAccountSeeder::class);

    $student = User::query()->where('student_uuid', IctAttendanceSchema::ACTIVE_UUID)->first();

    expect($student)->not->toBeNull()
        ->and($student->nipd)->not->toBeNull()
        ->and($student->email)->toBeNull()
        ->and($student->hasRole(Roles::Student))->toBeTrue();
});

it('skips accounts that already exist and never duplicates them', function () {
    $this->seed(StudentAccountSeeder::class);
    $first = User::query()->whereNotNull('student_uuid')->count();

    $this->seed(StudentAccountSeeder::class);

    expect(User::query()->whereNotNull('student_uuid')->count())->toBe($first)
        ->and(User::query()->where('student_uuid', IctAttendanceSchema::ACTIVE_UUID)->count())->toBe(1);
});

it('does nothing when seeding is switched off', function () {
    config(['library.students.seed_on_migrate' => false]);

    $this->seed(StudentAccountSeeder::class);

    expect(User::query()->whereNotNull('student_uuid')->count())->toBe(0);
});

it('honours the seed limit', function () {
    config(['library.students.seed_limit' => 1]);

    $this->seed(StudentAccountSeeder::class);

    expect(User::query()->whereNotNull('student_uuid')->count())->toBe(1);
});

it('stays quiet when the attendance database is unreachable', function () {
    config([
        'database.connections.absensi.host' => '127.0.0.1',
        'database.connections.absensi.port' => 1,
    ]);
    DB::purge('absensi');

    $this->seed(StudentAccountSeeder::class);

    expect(User::query()->whereNotNull('student_uuid')->count())->toBe(0);
});

it('is part of the default seed run', function () {
    $seeder = file_get_contents(database_path('seeders/DatabaseSeeder.php'));

    expect($seeder)->toContain('StudentAccountSeeder::class');
});
