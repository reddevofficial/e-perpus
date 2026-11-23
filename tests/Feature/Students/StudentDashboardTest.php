<?php

use App\Services\Student\BookmarkService;
use App\Services\Student\ReadingProgressService;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

/**
 * Student dashboard (/siswa): featured book, stats, recommendations, continue
 * reading, popular books, bookmarks, reading progress and notifications —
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
        ->assertDontSee('Lanjutkan membaca')
        ->assertDontSee('Buku populer');
});

it('shows continue reading with the real progress percentage', function () {
    $book = makeBookWithCopies(1, ['title' => 'Laskar Pelangi']);

    app(ReadingProgressService::class)->update(IctAttendanceSchema::ACTIVE_UUID, $book->getKey(), 40);

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee('Lanjutkan membaca')
        ->assertSee('Laskar Pelangi')
        ->assertSee('40% selesai');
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

it('saves reading progress from the book detail page', function () {
    $book = makeBookWithCopies(1, ['title' => 'Filosofi Teras']);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.book', ['book' => $book])
        ->set('readingProgress', 65)
        ->call('saveProgress')
        ->assertHasNoErrors()
        ->assertDispatched('notify');

    $this->assertDatabaseHas('reading_progress', [
        'student_uuid' => IctAttendanceSchema::ACTIVE_UUID,
        'book_id' => $book->getKey(),
        'progress' => 65,
    ]);

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.progress'))
        ->assertOk()
        ->assertSee('Filosofi Teras')
        ->assertSee('65%');
});

it('keeps the progress within 0..100', function () {
    $book = makeBookWithCopies(1, ['title' => 'Clamps']);

    app(ReadingProgressService::class)->update(IctAttendanceSchema::ACTIVE_UUID, $book->getKey(), 120);

    expect(app(ReadingProgressService::class)->percentFor(IctAttendanceSchema::ACTIVE_UUID, $book))->toBe(100);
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
