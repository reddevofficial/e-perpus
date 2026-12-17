<?php

use App\Enums\BorrowingRequestStatus;
use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests;
use App\Models\BorrowingRequest;
use App\Services\Borrowing\BorrowingRequestService;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function () {
    setUpAttendanceDatabase();
    Cache::flush();

    app(SettingsService::class)->set('borrowing.pending_request_ttl_minutes', 30);
    app(SettingsService::class)->flush();

    $this->actingAs(librarianUser());
});

function staleRequest(array $attributes = []): BorrowingRequest
{
    return pendingRequestFor(attendanceUuid('active'), [
        'requested_at' => now()->subMinutes(45),
        ...$attributes,
    ]);
}

it('cancels a pending request that was never processed in time', function () {
    $stale = staleRequest();

    $cancelled = app(BorrowingRequestService::class)->expireStale(30);

    expect($cancelled)->toBe(1);

    $stale->refresh();

    expect($stale->status)->toBe(BorrowingRequestStatus::Cancelled)
        ->and($stale->pending_key)->toBeNull()
        ->and($stale->processed_at)->not->toBeNull()
        ->and($stale->rejection_reason)->toContain('Dibatalkan otomatis');

    $this->assertDatabaseHas('activity_logs', ['action' => 'borrowing_request.expired']);
});

it('leaves recent pending requests untouched', function () {
    $fresh = pendingRequestFor(attendanceUuid('active'), ['requested_at' => now()->subMinutes(5)]);

    expect(app(BorrowingRequestService::class)->expireStale(30))->toBe(0);

    expect($fresh->refresh()->status)->toBe(BorrowingRequestStatus::Pending);
});

it('does not expire anything when the lifetime is disabled', function () {
    app(SettingsService::class)->set('borrowing.pending_request_ttl_minutes', 0);
    staleRequest();

    expect(app(BorrowingRequestService::class)->ttlMinutes())->toBe(0)
        ->and(app(BorrowingRequestService::class)->expireStale())->toBe(0);
});

it('expires requests through the scheduled command', function () {
    staleRequest();
    pendingRequestFor(attendanceUuid('second'), ['requested_at' => now()->subMinutes(2)]);

    $this->artisan('library:expire-requests')
        ->expectsOutputToContain('Cancelled 1 expired borrowing request(s).')
        ->assertSuccessful();

    expect(BorrowingRequest::query()->pending()->count())->toBe(1);
});

it('lets a student scan again once their stale request is released', function () {
    staleRequest();

    Livewire::test(ListBorrowingRequests::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow'])
        ->assertNotified('Permintaan peminjaman dibuat');

    expect(BorrowingRequest::query()->pending()->count())->toBe(1)
        ->and(BorrowingRequest::query()->where('status', BorrowingRequestStatus::Cancelled)->count())->toBe(1);
});

it('still rejects a second scan while the first request is fresh', function () {
    Livewire::test(ListBorrowingRequests::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow'])
        ->assertNotified('Permintaan peminjaman dibuat');

    Cache::flush();

    Livewire::test(ListBorrowingRequests::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow']);

    expect(BorrowingRequest::query()->count())->toBe(1);
});

it('renders the request list and detail pages with the cancel action', function () {
    $staff = librarianUser();
    $pending = pendingRequestFor(attendanceUuid('active'));

    $this->actingAs($staff)
        ->get(BorrowingRequestResource::getUrl('index'))
        ->assertOk()
        ->assertSee(__('panel.nav.borrowing_requests'));

    $this->actingAs($staff)
        ->get(BorrowingRequestResource::getUrl('view', ['record' => $pending]))
        ->assertOk()
        ->assertSee($pending->request_number);
});

it('releases the pending slot when staff cancel a request', function () {
    $pending = pendingRequestFor(attendanceUuid('active'));

    $pending->markCancelled(librarianUser(), 'Student walked away.');

    expect($pending->refresh()->status)->toBe(BorrowingRequestStatus::Cancelled)
        ->and($pending->pending_key)->toBeNull();

    Cache::flush();

    // A new scan is accepted immediately, without waiting for the scheduler.
    Livewire::test(ListBorrowingRequests::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow'])
        ->assertNotified('Permintaan peminjaman dibuat');
});
