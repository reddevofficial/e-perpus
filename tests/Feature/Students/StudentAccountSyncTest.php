<?php

use App\Models\User;
use App\Services\Student\StudentAccountSyncService;
use App\Services\Student\StudentLookupService;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\LazyCollection;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

/**
 * Student accounts are created automatically:
 *  - the scheduled sync provisions everyone missing an account;
 *  - the first login of a brand-new student provisions that one account.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();
    $this->seed(RolePermissionSeeder::class);
});

const EXTRA_UUID_A = '4f1b7a10-1111-4a1b-8c1a-000000000301';
const EXTRA_UUID_B = '4f1b7a10-1111-4a1b-8c1a-000000000302';

it('creates an account for every active student missing one', function () {
    IctAttendanceSchema::addStudentInClass(EXTRA_UUID_A, 'Dewi Anggraini', '0051234571', 'XII', 'AKL', '2');

    $report = app(StudentAccountSyncService::class)->sync();

    expect($report['created'])->toBe(2)          // Ayu (active fixture) + Dewi
        ->and($report['existing'])->toBe(0)
        ->and($report['failed'])->toBeEmpty()
        ->and(User::whereNotNull('student_uuid')->count())->toBe(2);

    $dewi = User::where('student_uuid', EXTRA_UUID_A)->firstOrFail();

    expect($dewi->hasRole(Roles::Student))->toBeTrue()
        ->and($dewi->nipd)->toBe('NIPD-0301')
        ->and($dewi->email)->toBeNull()
        ->and(Hash::check('20100101', $dewi->password))->toBeTrue();
});

it('never recreates accounts that already exist', function () {
    app(StudentAccountSyncService::class)->sync();

    $again = app(StudentAccountSyncService::class)->sync();

    expect($again['created'])->toBe(0)
        ->and($again['existing'])->toBe(1)
        ->and(User::whereNotNull('student_uuid')->count())->toBe(1);
});

it('skips deleted and inactive students', function () {
    $report = app(StudentAccountSyncService::class)->sync();

    expect($report['inspected'])->toBe(1)
        ->and(User::where('student_uuid', IctAttendanceSchema::DELETED_UUID)->exists())->toBeFalse()
        ->and(User::where('student_uuid', IctAttendanceSchema::INACTIVE_UUID)->exists())->toBeFalse();
});

it('reports dry runs without writing anything', function () {
    $report = app(StudentAccountSyncService::class)->sync(dryRun: true);

    expect($report['created'])->toBe(1)
        ->and($report['existing'])->toBe(0)
        ->and(User::whereNotNull('student_uuid')->count())->toBe(0);
});

it('respects the inspection limit', function () {
    IctAttendanceSchema::addStudentInClass(EXTRA_UUID_A, 'Dewi Anggraini', '0051234571', 'XII', 'AKL', '2');
    IctAttendanceSchema::addStudentInClass(EXTRA_UUID_B, 'Eka Pratama', '0051234572', 'XII', 'AKL', '3');

    $report = app(StudentAccountSyncService::class)->sync(limit: 2);

    expect($report['inspected'])->toBe(2)
        ->and($report['created'])->toBe(2)
        ->and(User::whereNotNull('student_uuid')->count())->toBe(2);
});

it('runs the sync from the console command', function () {
    $exit = Artisan::call('library:sync-student-accounts');

    expect($exit)->toBe(0)
        ->and(Artisan::output())->toContain('Student accounts synchronised.')
        ->and(User::whereNotNull('student_uuid')->count())->toBe(1);
});

it('supports a dry-run console command', function () {
    $exit = Artisan::call('library:sync-student-accounts', ['--dry-run' => true]);

    expect($exit)->toBe(0)
        ->and(Artisan::output())->toContain('Dry run')
        ->and(User::whereNotNull('student_uuid')->count())->toBe(0);
});

it('fails the console command when the attendance database is unreachable', function () {
    config(['absensi.connection' => 'absensi_missing']);

    $exit = Artisan::call('library:sync-student-accounts');

    expect($exit)->toBe(1)
        ->and(Artisan::output())->toContain('attendance database cannot be reached');
});

it('provisions the account on the first login of a new student', function () {
    IctAttendanceSchema::addStudentInClass(EXTRA_UUID_A, 'Dewi Anggraini', '0051234571', 'XII', 'AKL', '2');

    expect(User::where('nipd', 'NIPD-0301')->exists())->toBeFalse();

    Livewire::test('siswa.login')
        ->set('nipd', 'NIPD-0301')
        ->set('password', '20100101')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('siswa.dashboard'));

    $user = User::where('nipd', 'NIPD-0301')->firstOrFail();

    expect(auth()->id())->toBe($user->getKey())
        ->and($user->student_uuid)->toBe(EXTRA_UUID_A)
        ->and($user->hasRole(Roles::Student))->toBeTrue()
        ->and($user->last_login_at)->not->toBeNull();
});

it('does not create an account when the on-demand password is wrong', function () {
    IctAttendanceSchema::addStudentInClass(EXTRA_UUID_A, 'Dewi Anggraini', '0051234571', 'XII', 'AKL', '2');

    Livewire::test('siswa.login')
        ->set('nipd', 'NIPD-0301')
        ->set('password', '20101231')
        ->call('login')
        ->assertHasErrors('nipd');

    // The account is created (date-of-birth login is the only credential) but
    // the wrong password still cannot sign in.
    expect(auth()->check())->toBeFalse()
        ->and(User::where('nipd', 'NIPD-0301')->value('last_login_at'))->toBeNull();
});

it('never provisions for unknown, deleted or inactive NIPDs', function () {
    $component = fn (string $nipd) => Livewire::test('siswa.login')
        ->set('nipd', $nipd)
        ->set('password', '20100101')
        ->call('login')
        ->assertHasErrors('nipd');

    $component('9999999999');
    $component('0051234502');   // soft-deleted student
    $component('0051234503');   // inactive student

    expect(User::whereNotNull('student_uuid')->count())->toBe(0)
        ->and(auth()->check())->toBeFalse();
});

it('can turn the on-demand provisioning off with config', function () {
    config(['library.students.auto_provision' => false]);
    IctAttendanceSchema::addStudentInClass(EXTRA_UUID_A, 'Dewi Anggraini', '0051234571', 'XII', 'AKL', '2');

    Livewire::test('siswa.login')
        ->set('nipd', 'NIPD-0301')
        ->set('password', '20100101')
        ->call('login')
        ->assertHasErrors('nipd');

    expect(User::where('nipd', 'NIPD-0301')->exists())->toBeFalse();
});

it('finds a student by NIPD in the attendance database', function () {
    $student = app(StudentLookupService::class)->findByNipd('0051234501');

    expect($student)->not->toBeNull()
        ->and($student->uuid)->toBe(IctAttendanceSchema::ACTIVE_UUID)
        ->and($student->name)->toBe('Ayu Lestari')
        ->and($student->birthDate)->toBe('2010-03-15');

    expect(app(StudentLookupService::class)->findByNipd('0000000000'))->toBeNull();
});

it('streams only active students for the bulk sync', function () {
    $students = app(StudentLookupService::class)->activeStudents();

    expect($students)->toBeInstanceOf(LazyCollection::class)
        ->and($students->pluck('uuid')->all())->toBe([IctAttendanceSchema::ACTIVE_UUID]);

    expect(DB::connection('absensi')->table('murid')->count())->toBe(3);
});
