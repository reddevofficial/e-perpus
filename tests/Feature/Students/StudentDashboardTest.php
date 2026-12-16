<?php

use App\Services\Student\BookmarkService;
use App\Services\Student\StudentDashboardService;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

/**
 * Student dashboard (/siswa): featured book, stats, recommendations,
 * popular books, bookmarks and notifications —
 * all derived from real records.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();
});

it('renders the dashboard with greeting, featured book and sections', function () {
    $book = makeBookWithCopies(2, ['title' => 'Filosofi Teras', 'description' => 'Panduan hidup ala Stoa.']);
    activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID, 1);

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee('Pilihan minggu ini')
        ->assertSee('Filosofi Teras')
        ->assertSee('Bookmark')
        ->assertSee('Rekomendasi untukmu')
        ->assertSee('Buku populer')
        ->assertSee('Paling sering dipinjam');
});

it('shows the reading figures in the hero instead of separate stat cards', function () {
    $loan = activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID, 1);

    app(BookmarkService::class)->toggle(IctAttendanceSchema::ACTIVE_UUID, $loan->items->first()->bookCopy->book->getKey());

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.dashboard'))
        ->assertOk()
        // Hero facts stay; the four-card stat section is gone for good.
        ->assertSee('Sedang dibaca')
        ->assertSee('Sudah tamat')
        ->assertSee('Disimpan')
        ->assertDontSee('Buku selesai')
        ->assertDontSee('Aktivitas 30 hari')
        ->assertDontSee('grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4', false);
});

it('shows empty states when the library has no data', function () {
    $this->actingAs(studentPortalUser())
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee('Belum ada rekomendasi')
        ->assertDontSee('Buku populer');
});

it('toggles a bookmark from the dashboard and persists it', function () {
    $book = makeBookWithCopies(1, ['title' => 'Bumi Manusia']);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.dashboard')
        ->call('toggleBookmark', $book->getKey())
        ->assertDispatched('notify');

    $this->assertDatabaseHas('bookmarks', [
        'student_uuid' => IctAttendanceSchema::ACTIVE_UUID,
        'book_id' => $book->getKey(),
    ]);

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.bookmarks'))
        ->assertOk()
        ->assertSee('Bumi Manusia');

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.dashboard')
        ->call('toggleBookmark', $book->getKey())
        ->assertDispatched('notify');

    $this->assertDatabaseMissing('bookmarks', ['book_id' => $book->getKey()]);
});

it('shows notifications for overdue loans', function () {
    activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID, loanAttributes: [
        'borrowed_at' => now()->subDays(20),
        'due_date' => now()->subDays(10)->toDateString(),
    ]);

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.notifications'))
        ->assertOk()
        ->assertSee('Buku terlambat dikembalikan')
        ->assertSee('terlambat 10 hari');
});

it('keeps the dashboard free of notifications when nothing is due', function () {
    activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID);

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.notifications'))
        ->assertOk()
        ->assertSee('Tidak ada notifikasi');
});

it('has no coloured stat card section left on the dashboard', function () {
    $this->actingAs(studentPortalUser())
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertDontSee('border border-line bg-white px-4 py-3.5', false)
        ->assertDontSee('from-teal-100', false)
        ->assertDontSee('bg-teal-600', false)
        ->assertDontSee('bg-rose-600', false);
});

it('lists the books a student still has, the most urgent first', function () {
    $later = activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID, 1, ['due_date' => today()->addDays(6)->toDateString()]);
    $sooner = activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID, 1, ['due_date' => today()->addDays(2)->toDateString()]);

    $titleOf = fn ($loan) => $loan->items->first()->bookCopy->book->title;

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSeeInOrder([$titleOf($sooner).' perlu dikembalikan dalam 2 hari.', 'Sedang Anda pinjam', $titleOf($sooner), '2 hari lagi', $titleOf($later), '6 hari lagi'])
        ->assertDontSee('Cara meminjam buku');
});

it('explains how to borrow when the student has no loans', function () {
    $this->actingAs(studentPortalUser())
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee('Anda tidak punya pinjaman')
        ->assertSee('Cara meminjam buku')
        ->assertDontSee('Sedang Anda pinjam');
});

it('links each category to the filtered catalogue', function () {
    $book = makeBookWithCopies();

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee(route('siswa.books', ['kategori' => $book->category_id]), false);
});

it('puts returned books on the shelf of the student who read them', function () {
    $loan = activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID);
    $book = $loan->items->first()->bookCopy->book;

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee('Rak ini masih kosong');

    $loan->items->first()->update(['returned_at' => now()]);

    expect(app(StudentDashboardService::class)->finishedBooks(IctAttendanceSchema::ACTIVE_UUID)->modelKeys())->toBe([$book->getKey()])
        ->and(app(StudentDashboardService::class)->finishedBooks(IctAttendanceSchema::DELETED_UUID))->toBeEmpty();

    $this->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertDontSee('Rak ini masih kosong')
        ->assertSee('Setiap buku yang Anda kembalikan berdiri di sini.');
});
