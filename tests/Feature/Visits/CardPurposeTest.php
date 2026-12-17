<?php

use App\Enums\VisitPurpose;
use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests;
use App\Filament\Resources\Visits\Pages\ListVisits;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\BorrowingRequest;
use App\Models\User;
use App\Models\Visit;
use App\Services\Borrowing\LoanService;
use App\Services\Settings\SettingsService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

/**
 * A scanned card asks for its purpose on both desk pages, and nothing is
 * written before staff answer.
 */
beforeEach(function () {
    setUpAttendanceDatabase();
    Cache::flush();
    $this->staff = librarianUser();
    $this->actingAs($this->staff);
});

dataset('desk pages', [
    'visitors' => ListVisits::class,
    'borrowing requests' => ListBorrowingRequests::class,
]);

it('asks for the purpose and writes nothing yet', function (string $page) {
    Livewire::test($page)
        ->dispatch('scan-card', uuid: attendanceUuid('active'))
        ->assertActionMounted('chooseCardPurpose')
        ->assertMountedActionModalSee(['Ayu Lestari', 'XI PPLG A', 'Hanya Pengunjung', 'Pinjam Buku', 'Batal']);

    $this->assertDatabaseCount('visits', 0);
    $this->assertDatabaseCount('borrowing_requests', 0);
})->with('desk pages');

it('opens the same question from the card button', function (string $page) {
    Livewire::test($page)
        ->callAction(TestAction::make('createFromCard')->table(), ['uuid' => attendanceUuid('active')])
        ->assertActionMounted('chooseCardPurpose');

    $this->assertDatabaseCount('visits', 0);
})->with('desk pages');

it('records a visitor with the arrival time and opens the visitor page', function (string $page) {
    $this->travelTo(today()->setTime(9, 15));

    Livewire::test($page)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'visit'])
        ->assertNotified('Pengunjung dicatat')
        ->assertRedirect(VisitResource::getUrl('index'));

    $visit = Visit::query()->sole();

    expect($visit->student_name_snapshot)->toBe('Ayu Lestari')
        ->and($visit->visited_at->format('H:i'))->toBe('09:15')
        ->and($visit->recorded_by)->toBe($this->staff->getKey())
        ->and($visit->purpose)->toBe(VisitPurpose::Visit);
    $this->assertDatabaseCount('borrowing_requests', 0);
})->with('desk pages');

it('records a borrower as visitor too and opens the request page', function (string $page) {
    Livewire::test($page)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow'])
        ->assertNotified('Permintaan peminjaman dibuat')
        ->assertRedirect(BorrowingRequestResource::getUrl('index'));

    expect(Visit::query()->sole()->purpose)->toBe(VisitPurpose::Borrow)
        ->and(BorrowingRequest::query()->pending()->count())->toBe(1);
})->with('desk pages');

it('writes nothing when the dialog is cancelled', function () {
    Livewire::test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->call('unmountAction')
        ->assertActionNotMounted('chooseCardPurpose');

    $this->assertDatabaseCount('visits', 0);
    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('replaces the student when another card is scanned', function () {
    Livewire::test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->call('scan', attendanceUuid('second'))
        ->callMountedAction(['purpose' => 'visit']);

    expect(Visit::query()->sole()->student_uuid)->toBe(attendanceUuid('second'));
});

it('keeps one visit per day with the first arrival time', function () {
    $scan = fn () => Livewire::test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'visit']);

    $this->travelTo(today()->setTime(8, 0));
    $scan();

    $this->travelTo(today()->setTime(13, 0));
    $scan()->assertNotified('Sudah tercatat hari ini');

    expect(Visit::query()->sole()->visited_at->format('H:i'))->toBe('08:00');

    $this->travelTo(today()->addDay()->setTime(7, 30));
    $scan();

    expect(Visit::query()->count())->toBe(2);
});

it('turns the visit of the day into a borrowing visit, and back once the request is cancelled', function () {
    foreach (['visit', 'borrow'] as $purpose) {
        Livewire::test(ListVisits::class)
            ->call('scan', attendanceUuid('active'))
            ->callMountedAction(['purpose' => $purpose]);
    }

    $visit = Visit::query()->sole();
    expect($visit->purpose)->toBe(VisitPurpose::Borrow);

    $visit->borrowingRequest->markCancelled($this->staff);

    expect($visit->fresh()->purpose)->toBe(VisitPurpose::Visit);
});

it('links a request that is still waiting', function () {
    $pending = pendingRequestFor();

    Livewire::test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow'])
        ->assertNotified('Sudah ada permintaan')
        ->assertRedirect(BorrowingRequestResource::getUrl('index'));

    expect(Visit::query()->sole()->borrowing_request_id)->toBe($pending->getKey());
    $this->assertDatabaseCount('borrowing_requests', 1);
});

it('stays a borrowing visit when a second request of the day is cancelled', function () {
    $borrow = fn () => Livewire::test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow']);

    $borrow();
    BorrowingRequest::query()->sole()->markBorrowed($this->staff);
    $borrow();
    BorrowingRequest::query()->pending()->sole()->markCancelled($this->staff);

    expect(Visit::query()->sole()->purpose)->toBe(VisitPurpose::Borrow);
});

it('still records the visit when the borrowing limit is reached', function () {
    activeLoanForStudent(attendanceUuid('active'), 3);

    Livewire::test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow'])
        ->assertNotified('Peminjaman belum bisa dibuat')
        ->assertNoRedirect();

    expect(Visit::query()->sole()->purpose)->toBe(VisitPurpose::Visit);
    $this->assertDatabaseCount('borrowing_requests', 0);
});

it('lets a student with overdue books borrow again', function () {
    activeLoanForStudent(attendanceUuid('active'), 1, [
        'borrowed_at' => now()->subDays(20),
        'due_date' => now()->subDays(10)->toDateString(),
    ]);

    Livewire::test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow'])
        ->assertNotified('Permintaan peminjaman dibuat');

    $loan = app(LoanService::class)->borrow(
        BorrowingRequest::query()->pending()->sole(),
        [makeBookWithCopies(1)->copies->first()->getKey()],
        $this->staff,
        now(),
        now()->addDays(7),
    );

    expect($loan->exists)->toBeTrue();
});

it('still blocks overdue students when the school switches the rule on', function () {
    app(SettingsService::class)->set('borrowing.block_when_overdue', true);
    activeLoanForStudent(attendanceUuid('active'), 1, [
        'borrowed_at' => now()->subDays(20),
        'due_date' => now()->subDays(10)->toDateString(),
    ]);

    Livewire::test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow'])
        ->assertNotified('Peminjaman belum bisa dibuat');
});

it('opens no dialog for a card that cannot be used', function (string $uuid, string $title) {
    Livewire::test(ListVisits::class)
        ->call('scan', $uuid)
        ->assertNotified($title)
        ->assertActionNotMounted('chooseCardPurpose');

    $this->assertDatabaseCount('visits', 0);
})->with([
    'unknown' => [fn () => attendanceUuid('unknown'), 'Kartu tidak dikenali'],
    'inactive' => [fn () => attendanceUuid('inactive'), 'Siswa tidak aktif'],
    'malformed' => ['not-a-uuid', 'Bukan kartu siswa'],
]);

it('ignores a purpose the account may not choose', function () {
    $viewer = User::factory()->create(['is_active' => true]);
    $viewer->givePermissionTo('visits.view');

    Livewire::actingAs($viewer)->test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'borrow']);

    Livewire::actingAs($viewer)->test(ListVisits::class)
        ->call('scan', attendanceUuid('active'))
        ->callMountedAction(['purpose' => 'visit']);

    $this->assertDatabaseCount('visits', 0);
    $this->assertDatabaseCount('borrowing_requests', 0);
});
