<?php

use App\Enums\BorrowingRequestStatus;
use App\Models\BorrowingRequest;
use App\Models\ScannerDevice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    setUpAttendanceDatabase();
    Cache::flush();

    $this->device = ScannerDevice::factory()->create([
        'code' => 'TAB-SCAN1',
        'pairing_code_hash' => bcrypt('246810'),
    ]);
});

it('rejects scans from an unpaired tablet', function () {
    $this->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertStatus(419)
        ->assertJsonPath('status', 'unauthorized');

    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('rejects scans from an inactive device', function () {
    $inactive = ScannerDevice::factory()->create(['is_active' => false]);

    $this->withSession(['scanner_device_id' => $inactive->getKey()])
        ->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertStatus(419);

    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('rejects a malformed UUID at validation', function () {
    $this->withSession(['scanner_device_id' => $this->device->getKey()])
        ->postJson('/scanner/scan', ['uuid' => 'bukan-uuid'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('uuid');

    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('rejects an unknown student card', function () {
    $this->withSession(['scanner_device_id' => $this->device->getKey()])
        ->postJson('/scanner/scan', ['uuid' => attendanceUuid('unknown')])
        ->assertStatus(404)
        ->assertJsonPath('status', 'invalid');

    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('rejects an inactive student', function () {
    $this->withSession(['scanner_device_id' => $this->device->getKey()])
        ->postJson('/scanner/scan', ['uuid' => attendanceUuid('inactive')])
        ->assertStatus(403)
        ->assertJsonPath('status', 'inactive');

    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('creates a pending request from a verified scan', function () {
    $response = $this->withSession(['scanner_device_id' => $this->device->getKey()])
        ->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertCreated()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('request.student.name', 'Ayu Lestari')
        ->assertJsonPath('request.student.class', 'XI PPLG A');

    $request = BorrowingRequest::firstOrFail();

    expect($request->status)->toBe(BorrowingRequestStatus::Pending)
        ->and($request->student_uuid)->toBe(attendanceUuid('active'))
        ->and($request->student_name_snapshot)->toBe('Ayu Lestari')
        ->and($request->student_number_snapshot)->toBe('0051234561')
        ->and($request->scanner_device_id)->toBe($this->device->getKey())
        ->and($request->requested_at)->not->toBeNull();

    expect($response->json('request.number'))->toBe($request->request_number);

    // A scan must never create a loan or move stock.
    $this->assertDatabaseCount('loans', 0);
    $this->assertDatabaseCount('loan_items', 0);
    $this->assertDatabaseCount('book_copies', 0);

    $this->assertDatabaseHas('activity_logs', ['action' => 'borrowing_request.created']);
});

it('ignores repeated reads of the same card inside the duplicate window', function () {
    $session = ['scanner_device_id' => $this->device->getKey()];

    $this->withSession($session)->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertCreated();

    $this->withSession($session)->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertStatus(409)
        ->assertJsonPath('status', 'duplicate');

    $this->assertDatabaseCount('borrowing_requests', 1);
});

it('prevents a second pending request for the same student', function () {
    $session = ['scanner_device_id' => $this->device->getKey()];

    $this->withSession($session)->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertCreated();

    // Clear the short duplicate-read cache; the pending request itself must
    // still block a second scan.
    Cache::flush();

    $this->withSession($session)->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertStatus(409)
        ->assertJsonPath('status', 'duplicate');

    $this->assertDatabaseCount('borrowing_requests', 1);
});

it('allows different students to scan independently', function () {
    $session = ['scanner_device_id' => $this->device->getKey()];

    $this->withSession($session)->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])->assertCreated();
    $this->withSession($session)->postJson('/scanner/scan', ['uuid' => attendanceUuid('second')])->assertCreated();

    $this->assertDatabaseCount('borrowing_requests', 2);
});

it('fails safely when the attendance database is unavailable', function () {
    config(['database.connections.absensi.database' => 'e_perpus_missing_attendance_db']);
    DB::purge('absensi');

    $this->withSession(['scanner_device_id' => $this->device->getKey()])
        ->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertStatus(503)
        ->assertJsonPath('status', 'unavailable');

    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('blocks a student who reached the borrowing limit', function () {
    activeLoanForStudent(attendanceUuid('active'), 3);

    $this->withSession(['scanner_device_id' => $this->device->getKey()])
        ->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertStatus(422)
        ->assertJsonPath('status', 'blocked');

    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('blocks a student with overdue books', function () {
    activeLoanForStudent(attendanceUuid('active'), 1, [
        'borrowed_at' => now()->subDays(20),
        'due_date' => now()->subDays(10)->toDateString(),
    ]);

    $this->withSession(['scanner_device_id' => $this->device->getKey()])
        ->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])
        ->assertStatus(422)
        ->assertJsonPath('status', 'blocked');

    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('throttles rapid scan requests', function () {
    config(['library.scanner.scans_per_minute' => 2]);

    $session = ['scanner_device_id' => $this->device->getKey()];

    $this->withSession($session)->postJson('/scanner/scan', ['uuid' => attendanceUuid('active')])->assertCreated();
    $this->withSession($session)->postJson('/scanner/scan', ['uuid' => attendanceUuid('second')])->assertCreated();
    $this->withSession($session)->postJson('/scanner/scan', ['uuid' => attendanceUuid('unknown')])->assertStatus(429);
});
