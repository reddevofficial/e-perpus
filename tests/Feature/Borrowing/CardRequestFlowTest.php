<?php

use App\Enums\BorrowingRequestStatus;
use App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests;
use App\Models\BorrowingRequest;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;

/**
 * Card → borrowing request flow.
 *
 * Covers the diagnostic command and the desk fallback used when the tablet
 * cannot reach the server.
 */
beforeEach(function () {
    setUpAttendanceDatabase();
    Cache::flush();
});

it('reports that an active student card is ready to create a request', function () {
    $this->artisan('library:check-card', ['uuid' => attendanceUuid('active')])
        ->expectsOutputToContain('READY')
        ->assertSuccessful();

    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('explains a malformed card payload without querying', function () {
    $this->artisan('library:check-card', ['uuid' => 'bukan-uuid'])
        ->expectsOutputToContain('UUID format: INVALID');
});

it('explains an unknown card', function () {
    $this->artisan('library:check-card', ['uuid' => attendanceUuid('unknown')])
        ->expectsOutputToContain('No such student');
});

it('explains an inactive student card', function () {
    $this->artisan('library:check-card', ['uuid' => attendanceUuid('inactive')])
        ->expectsOutputToContain('not active');
});

it('explains a pending request that would answer 409', function () {
    pendingRequestFor(attendanceUuid('active'));

    $this->artisan('library:check-card', ['uuid' => attendanceUuid('active')])
        ->expectsOutputToContain('pending borrowing request already exists');
});

it('creates the same pending request from the desk when the tablet cannot scan', function () {
    $this->actingAs(librarianUser());

    Livewire::test(ListBorrowingRequests::class)
        ->callAction(TestAction::make('createFromCard')->table(), ['uuid' => attendanceUuid('active')])
        ->callMountedAction(['purpose' => 'borrow']);

    $request = BorrowingRequest::sole();

    expect($request->status)->toBe(BorrowingRequestStatus::Pending)
        ->and($request->student_uuid)->toBe(attendanceUuid('active'))
        ->and($request->scanner_device_id)->toBeNull();
});

it('does not duplicate a pending request created from the desk', function () {
    $this->actingAs(librarianUser());

    pendingRequestFor(attendanceUuid('active'));

    Livewire::test(ListBorrowingRequests::class)
        ->callAction(TestAction::make('createFromCard')->table(), ['uuid' => attendanceUuid('active')])
        ->callMountedAction(['purpose' => 'borrow']);

    $this->assertDatabaseCount('borrowing_requests', 1);
});

it('logs rejected scans with the reason and staff member', function () {
    $staff = librarianUser();
    $this->actingAs($staff);

    Log::spy();

    Livewire::test(ListBorrowingRequests::class)
        ->call('scan', attendanceUuid('inactive'))
        ->assertNotified('Siswa tidak aktif');

    Log::shouldHaveReceived('warning')
        ->withArgs(fn (string $message, array $context = []) => $message === 'Pindaian ditolak'
            && ($context['reason'] ?? null) === 'Siswa tidak aktif'
            && ($context['staff'] ?? null) === $staff->getKey())
        ->once();
});
