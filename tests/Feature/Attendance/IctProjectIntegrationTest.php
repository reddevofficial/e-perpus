<?php

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests;
use App\Models\BorrowingRequest;
use App\Models\ScannerDevice;
use App\Services\Borrowing\BorrowingRequestService;
use App\Services\Student\StudentLookupService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

/**
 * Integration tests against the real ICT Project schema shape.
 *
 * The tables are recreated in the dedicated `absensi_test` database with the
 * same structure as the live `absensi` database (murid + rombel + tingkat +
 * jurusan + indeks). The production database is never touched.
 */
const ICT_ACTIVE_UUID = IctAttendanceSchema::ACTIVE_UUID;
const ICT_DELETED_UUID = IctAttendanceSchema::DELETED_UUID;
const ICT_INACTIVE_UUID = IctAttendanceSchema::INACTIVE_UUID;

beforeEach(function () {
    IctAttendanceSchema::create();

    config([
        'absensi.connection' => 'absensi',
        'absensi.table' => 'murid',
        'absensi.primary_key' => 'id',
        'absensi.columns' => [
            'uuid' => 'uuid',
            'name' => 'nama',
            'student_number' => 'nisn',
            'class' => null,
            'is_active' => 'status',
        ],
        'absensi.active_value' => 'aktif',
        'absensi.soft_delete_column' => 'deleted_at',
        'absensi.cache_ttl' => 0,
        'absensi.class_join' => [
            'table' => null,
            'foreign_key' => 'class_id',
            'owner_key' => 'id',
            'name_column' => 'name',
            'joins' => [
                ['table' => 'rombel', 'first' => 'murid.rombel_id', 'second' => 'rombel.id'],
                ['table' => 'tingkat', 'first' => 'rombel.tingkat_id', 'second' => 'tingkat.id'],
                ['table' => 'jurusan', 'first' => 'rombel.jurusan_id', 'second' => 'jurusan.id'],
                ['table' => 'indeks', 'first' => 'rombel.indeks_id', 'second' => 'indeks.id'],
            ],
            'name_expression' => "CONCAT_WS(' ', tingkat.nama, jurusan.nama, indeks.nama)",
        ],
    ]);

    Cache::flush();
});

it('defines the second database connection for the ICT Project', function () {
    $connection = config('database.connections.absensi');

    expect(config('absensi.connection'))->toBe('absensi')
        ->and($connection)->toBeArray()
        ->and($connection['driver'])->toBe('mysql')
        ->and($connection['database'])->toBe(env('ABSENSI_DB_DATABASE', env('DB_ABSENSI_DATABASE')))
        ->and($connection['charset'])->toBe('utf8mb4');

    expect(app(StudentLookupService::class)->isAvailable())->toBeTrue();
});

it('finds an active student by QR UUID and composes the class name from rombel tables', function () {
    $student = app(StudentLookupService::class)->findByUuid(ICT_ACTIVE_UUID);

    expect($student->uuid)->toBe(ICT_ACTIVE_UUID)
        ->and($student->name)->toBe('Ayu Lestari')
        ->and($student->studentNumber)->toBe('0051234561')
        ->and($student->className)->toBe('XI TKI 1')
        ->and($student->isActive)->toBeTrue();
});

it('rejects a soft-deleted student', function () {
    app(StudentLookupService::class)->findByUuid(ICT_DELETED_UUID);
})->throws(StudentNotFoundException::class);

it('rejects a student whose status is not active', function () {
    app(StudentLookupService::class)->findByUuid(ICT_INACTIVE_UUID);
})->throws(StudentInactiveException::class);

it('rejects a well-formed UUID that does not exist', function () {
    app(StudentLookupService::class)->findByUuid('11111111-1111-4111-8111-111111111111');
})->throws(StudentNotFoundException::class);

it('rejects a malformed UUID without querying the attendance database', function () {
    DB::connection('absensi')->enableQueryLog();

    try {
        app(StudentLookupService::class)->findByUuid('bukan-uuid-siswa');
        $this->fail('A malformed UUID must be rejected.');
    } catch (StudentNotFoundException) {
        // expected
    }

    $queries = collect(DB::connection('absensi')->getQueryLog())
        ->filter(fn (array $query) => str_contains($query['query'], 'murid'));

    expect($queries)->toBeEmpty();
});

it('fails closed when the attendance database cannot be reached', function () {
    config(['database.connections.absensi.database' => 'e_perpus_missing_attendance_db']);
    DB::purge('absensi');

    expect(fn () => app(StudentLookupService::class)->findByUuid(ICT_ACTIVE_UUID))
        ->toThrow(AttendanceDatabaseUnavailableException::class);
});

it('creates a borrowing request with an immutable snapshot from the ICT schema', function () {
    $request = app(BorrowingRequestService::class)->createFromScan(
        ICT_ACTIVE_UUID,
        ScannerDevice::factory()->create(),
        '127.0.0.1',
    );

    expect($request->student_name_snapshot)->toBe('Ayu Lestari')
        ->and($request->student_number_snapshot)->toBe('0051234561')
        ->and($request->student_class_snapshot)->toBe('XI TKI 1')
        ->and($request->student_uuid)->toBe(ICT_ACTIVE_UUID)
        ->and($request->isPending())->toBeTrue();

    // Changing the source data later must not rewrite the recorded snapshot.
    DB::connection('absensi')->table('murid')
        ->where('uuid', ICT_ACTIVE_UUID)
        ->update(['nama' => 'Ayu Lestari (berubah)', 'rombel_id' => null]);

    expect($request->refresh()->student_name_snapshot)->toBe('Ayu Lestari')
        ->and($request->student_class_snapshot)->toBe('XI TKI 1');
});

it('creates a borrowing request end to end from a card scan', function () {
    $this->actingAs(librarianUser());

    Livewire::test(ListBorrowingRequests::class)
        ->call('scan', ICT_ACTIVE_UUID)
        ->callMountedAction(['purpose' => 'borrow'])
        ->assertNotified('Permintaan peminjaman dibuat');

    expect(BorrowingRequest::query()->pending()->count())->toBe(1);
});

it('returns a clear error for an inactive student from a card scan', function () {
    $this->actingAs(librarianUser());

    Livewire::test(ListBorrowingRequests::class)
        ->call('scan', ICT_INACTIVE_UUID)
        ->assertNotified('Siswa tidak aktif');
});

it('rejects an unknown card from a card scan', function () {
    $this->actingAs(librarianUser());

    Livewire::test(ListBorrowingRequests::class)
        ->call('scan', '11111111-1111-4111-8111-111111111111')
        ->assertNotified('Kartu tidak dikenali');
});

it('refuses to write demo tables when the mapping targets the real schema', function () {
    $this->artisan('absensi:demo')
        ->expectsOutputToContain('Refusing to write demo tables')
        ->assertFailed();
});
