<?php

use App\DTOs\StudentData;
use App\Exceptions\StudentWithoutBirthDateException;
use App\Models\User;
use App\Services\Student\StudentAccountService;
use App\Services\Student\StudentLookupService;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\Support\IctAttendanceSchema;

/**
 * Student date of birth and the student account whose password is that date.
 *
 * Password format is Ymd, e.g. 17 January 2009 -> "20090117".
 */
beforeEach(function () {
    IctAttendanceSchema::create();

    config([
        'absensi.connection' => 'absensi',
        'absensi.table' => 'murid',
        'absensi.columns' => [
            'uuid' => 'uuid',
            'name' => 'nama',
            'student_number' => 'nisn',
            'birth_date' => 'tanggal_lahir',
            'class' => null,
            'is_active' => 'status',
        ],
        'absensi.active_value' => 'aktif',
        'absensi.soft_delete_column' => 'deleted_at',
        'absensi.cache_ttl' => 0,
        'absensi.class_join' => [
            'table' => null,
            'joins' => [
                ['table' => 'rombel', 'first' => 'murid.rombel_id', 'second' => 'rombel.id'],
                ['table' => 'tingkat', 'first' => 'rombel.tingkat_id', 'second' => 'tingkat.id'],
                ['table' => 'jurusan', 'first' => 'rombel.jurusan_id', 'second' => 'jurusan.id'],
                ['table' => 'indeks', 'first' => 'rombel.indeks_id', 'second' => 'indeks.id'],
            ],
            'name_expression' => "CONCAT_WS(' ', tingkat.nama, jurusan.nama, indeks.nama)",
        ],
        'library.students.password_format' => 'Ymd',
    ]);

    Cache::flush();
});

it('reads the date of birth from the attendance database', function () {
    $student = app(StudentLookupService::class)->findByUuid(IctAttendanceSchema::ACTIVE_UUID);

    expect($student->birthDate)->toBe('2010-03-15')
        ->and($student->defaultPassword())->toBe('20100315');
});

it('formats the date of birth password as yyyymmdd', function () {
    $student = new StudentData(
        uuid: '4f1b7a10-1111-4a1b-8c1a-000000000109',
        name: 'Rizky Pratama',
        birthDate: '2009-01-17',
    );

    expect($student->defaultPassword())->toBe('20090117');
});

it('creates a student account whose password is the date of birth', function () {
    $user = app(StudentAccountService::class)->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID);

    expect($user->nipd)->toBe('0051234501')
        ->and($user->email)->toBeNull()
        ->and($user->student_uuid)->toBe(IctAttendanceSchema::ACTIVE_UUID)
        ->and($user->hasRole(Roles::Student))->toBeTrue()
        ->and(Hash::check('20100315', $user->password))->toBeTrue()
        ->and($user->is_active)->toBeTrue();
});

it('refreshes the same account instead of creating a second one', function () {
    $service = app(StudentAccountService::class);

    $first = $service->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID);
    $second = $service->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID);

    expect($second->getKey())->toBe($first->getKey())
        ->and(User::query()->whereNotNull('student_uuid')->count())->toBe(1)
        ->and($second->roles->pluck('name')->all())->toBe([Roles::Student]);
});

it('accepts an explicit password override', function () {
    $user = app(StudentAccountService::class)
        ->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID, 'Rahasia-2026');

    expect(Hash::check('Rahasia-2026', $user->password))->toBeTrue();
});

it('refuses to create an account without a date of birth', function () {
    $student = new StudentData(
        uuid: '4f1b7a10-1111-4a1b-8c1a-00000000010a',
        name: 'Tanpa Tanggal Lahir',
    );

    app(StudentAccountService::class)->provision($student);
})->throws(StudentWithoutBirthDateException::class);

it('keeps student accounts out of the admin panel', function () {
    $user = app(StudentAccountService::class)->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID);

    $panel = filament()->getPanel('admin');

    expect($user->canAccessPanel($panel))->toBeFalse()
        ->and($user->isStudent())->toBeTrue();
});

it('creates the account from the command without printing the password', function () {
    $this->artisan('library:student-account', ['uuid' => IctAttendanceSchema::ACTIVE_UUID])
        ->expectsOutputToContain('Student account ready.')
        ->expectsOutputToContain('0051234501')
        ->doesntExpectOutputToContain('20100315')
        ->assertSuccessful();

    expect(User::query()->where('student_uuid', IctAttendanceSchema::ACTIVE_UUID)->exists())->toBeTrue();
});

it('reports an unknown card from the command', function () {
    $this->artisan('library:student-account', ['uuid' => '11111111-1111-4111-8111-111111111111'])
        ->expectsOutputToContain('No student matches that card UUID.')
        ->assertFailed();
});

it('registers the student role in the seeder', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Role::findByName(Roles::Student)->permissions)->toHaveCount(0);
});

it('keeps the student email empty and allows many empty emails', function () {
    $service = app(StudentAccountService::class);

    $first = $service->provision(new StudentData(
        uuid: '4f1b7a10-1111-4a1b-8c1a-000000000201',
        name: 'Siswa Pertama',
        studentNumber: '0050000001',
        nipd: '30001',
        birthDate: '2010-02-11',
    ));

    $second = $service->provision(new StudentData(
        uuid: '4f1b7a10-1111-4a1b-8c1a-000000000202',
        name: 'Siswa Kedua',
        studentNumber: '0050000002',
        nipd: '30002',
        birthDate: '2010-03-12',
    ));

    expect($first->email)->toBeNull()
        ->and($second->email)->toBeNull()
        ->and($first->nipd)->toBe('30001')
        ->and($second->nipd)->toBe('30002');
});
