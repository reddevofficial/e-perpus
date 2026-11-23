<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanItem;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

/**
 * Catalogue filters on /siswa/buku: category chips and the popularity sort.
 * Every figure comes from real books/computers rows.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();
});

/** Records $times real loans for the book, so `loan_items_count` grows. */
function lendBookTimes(Book $book, int $times = 1): void
{
    $copy = $book->copies()->first();

    foreach (range(1, $times) as $ignored) {
        $loan = Loan::factory()->create([
            'student_uuid' => IctAttendanceSchema::ACTIVE_UUID,
            'staff_id' => adminUser()->getKey(),
        ]);

        // Closed items only: an open loan item per copy is unique at DB level.
        LoanItem::create([
            'loan_id' => $loan->getKey(),
            'book_copy_id' => $copy->getKey(),
            'returned_at' => now()->subDays($ignored),
        ]);
    }
}

it('lists category chips only for categories that have books', function () {
    $used = Category::factory()->create(['name' => 'Sains']);
    Category::factory()->create(['name' => 'Kategori Kosong']);
    makeBookWithCopies(1, ['title' => 'Fisika Dasar', 'category_id' => $used->getKey()]);

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.books'))
        ->assertOk()
        ->assertSee('Semua kategori')
        ->assertSee('Sains')
        ->assertDontSee('Kategori Kosong');
});

it('filters the catalogue by category', function () {
    $science = Category::factory()->create(['name' => 'Sains']);
    $fiction = Category::factory()->create(['name' => 'Fiksi']);

    makeBookWithCopies(1, ['title' => 'Fisika Dasar', 'category_id' => $science->getKey()]);
    makeBookWithCopies(1, ['title' => 'Cerita Rakyat', 'category_id' => $fiction->getKey()]);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->assertSee('Fisika Dasar')
        ->assertSee('Cerita Rakyat')
        ->call('setCategory', (string) $science->getKey())
        ->assertSet('category', (string) $science->getKey())
        ->assertSee('Fisika Dasar')
        ->assertDontSee('Cerita Rakyat')
        ->assertSee('di kategori')
        ->assertSee('Hapus semua filter');
});

it('sorts the catalogue by popularity', function () {
    $popular = makeBookWithCopies(1, ['title' => 'Sering Dipinjam']);
    makeBookWithCopies(1, ['title' => 'Jarang Dipinjam']);

    lendBookTimes($popular, 3);

    $html = Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->call('setSort', 'populer')
        ->assertSet('sort', 'populer')
        ->assertSee('diurutkan dari yang paling populer')
        ->assertSee('3× dipinjam')
        ->html();

    expect(strpos($html, 'Sering Dipinjam'))->toBeLessThan(strpos($html, 'Jarang Dipinjam'));
});

it('sorts the catalogue from the newest book', function () {
    makeBookWithCopies(1, ['title' => 'Koleksi Lama']);
    makeBookWithCopies(1, ['title' => 'Koleksi Baru']);

    $html = Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->call('setSort', 'terbaru')
        ->assertSee('diurutkan dari yang terbaru')
        ->html();

    expect(strpos($html, 'Koleksi Baru'))->toBeLessThan(strpos($html, 'Koleksi Lama'));
});

it('reads the category and sort filter from the url', function () {
    $science = Category::factory()->create(['name' => 'Sains']);
    makeBookWithCopies(1, ['title' => 'Fisika Dasar', 'category_id' => $science->getKey()]);
    makeBookWithCopies(1, ['title' => 'Cerita Rakyat']);

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.books', ['kategori' => (string) $science->getKey(), 'urut' => 'populer']))
        ->assertOk()
        ->assertSee('Fisika Dasar')
        ->assertDontSee('Cerita Rakyat')
        ->assertSee('di kategori')
        ->assertSee('diurutkan dari yang paling populer');
});

it('clears every filter at once', function () {
    $science = Category::factory()->create(['name' => 'Sains']);
    makeBookWithCopies(1, ['title' => 'Fisika Dasar', 'category_id' => $science->getKey()]);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->set('search', 'Fisika')
        ->call('setCategory', (string) $science->getKey())
        ->call('setSort', 'populer')
        ->call('resetFilters')
        ->assertSet('search', '')
        ->assertSet('category', '')
        ->assertSet('sort', '')
        ->assertDontSee('Hapus semua filter');
});

it('offers a way out when the filter finds nothing', function () {
    $empty = Category::factory()->create(['name' => 'Kosong']);
    makeBookWithCopies(1, ['title' => 'Fisika Dasar']);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->call('setCategory', (string) $empty->getKey())
        ->assertSee('Tidak ada buku ditemukan')
        ->assertSee('Hapus filter');
});

it('ignores an unknown sort value', function () {
    makeBookWithCopies(1, ['title' => 'Fisika Dasar']);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->call('setSort', 'drop-table')
        ->assertSet('sort', '');
});
