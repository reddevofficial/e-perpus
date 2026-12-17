<?php

use App\Enums\BorrowingRequestStatus;
use App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests;
use App\Models\BorrowingRequest;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

/**
 * Card scans land on the pending request list itself: the desk scanner types
 * the card UUID, the page listens for `scan-card` and, once staff choose to
 * borrow, creates the request that appears in the table.
 */
beforeEach(function () {
    setUpAttendanceDatabase();
    Cache::flush();
});

it('creates a pending request from a scanned card and shows it in the table', function () {
    $this->actingAs(librarianUser());

    Livewire::test(ListBorrowingRequests::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow']);

    Livewire::test(ListBorrowingRequests::class)
        ->assertCanSeeTableRecords(BorrowingRequest::query()->get());

    $request = BorrowingRequest::query()->sole();

    expect($request->status)->toBe(BorrowingRequestStatus::Pending)
        ->and($request->student_uuid)->toBe(attendanceUuid('active'))
        ->and($request->student_name_snapshot)->not->toBeEmpty();
});

it('listens on the scan-card browser event', function () {
    $this->actingAs(librarianUser());

    Livewire::test(ListBorrowingRequests::class)
        ->dispatch('scan-card', uuid: attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow']);

    Livewire::test(ListBorrowingRequests::class)
        ->assertCanSeeTableRecords(BorrowingRequest::query()->get());

    expect(BorrowingRequest::query()->count())->toBe(1);
});

it('refuses a second pending request for the same student', function () {
    $this->actingAs(librarianUser());

    $page = Livewire::test(ListBorrowingRequests::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow']);

    $page->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow']);

    expect(BorrowingRequest::query()->count())->toBe(1);
});

it('writes nothing for unknown, inactive or malformed cards', function () {
    $this->actingAs(librarianUser());

    $page = Livewire::test(ListBorrowingRequests::class);

    $page->call('scan', attendanceUuid('unknown'));
    $page->call('scan', attendanceUuid('inactive'));
    $page->call('scan', 'not-a-uuid');

    expect(BorrowingRequest::query()->count())->toBe(0);
});

it('throttles scans from one staff member', function () {
    config()->set('library.scanner.scans_per_minute', 2);

    $this->actingAs(librarianUser());

    $page = Livewire::test(ListBorrowingRequests::class);

    $page->call('scan', attendanceUuid('unknown'));
    $page->call('scan', attendanceUuid('unknown'));
    $page->call('scan', attendanceUuid('unknown'));

    expect(BorrowingRequest::query()->count())->toBe(0);
});

it('no longer serves a separate scan station page', function () {
    $this->actingAs(adminUser())->get('/petugas/scan')->assertNotFound();
    $this->get('/scanner')->assertNotFound();
    $this->get('/scanner/hardware')->assertNotFound();
});

it('serves the scanner capture script only on the card pages', function () {
    $this->actingAs(librarianUser());

    $this->get('/petugas/borrowing-requests')
        ->assertOk()
        ->assertSee('scan-card', false);

    $this->get('/petugas/books')->assertOk()->assertDontSee('scan-card', false);
});

it('does not capture keystrokes typed into form fields', function () {
    $script = file_get_contents(resource_path('views/filament/partials/scan-capture.blade.php'));

    expect($script)
        ->toContain("['INPUT', 'TEXTAREA', 'SELECT']")
        ->toContain("window.Livewire.dispatch('scan-card'");
});
