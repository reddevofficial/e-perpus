<?php

use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanItem;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

/**
 * Themed pagination (x-siswa.pagination) on the student catalogue and history.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();
});

/** Creates $count books with explicit unique ISBN and inventory numbers. */
function seedCatalogue(int $count): void
{
    // One category for the whole set: CategoryFactory's unique word pool only
    // holds eight values per process.
    $category = Category::query()->create(['name' => 'Umum']);

    foreach (range(1, $count) as $index) {
        makeBookWithCopies(1, [
            'title' => sprintf('Buku %02d', $index),
            'isbn' => sprintf('978602%07d', $index),
            'category_id' => $category->getKey(),
        ], [
            'inventory_number' => sprintf('INV-PG-%06d', $index),
            'barcode' => sprintf('BC-PG-%06d', $index),
        ]);
    }
}

it('renders the themed pagination with a range summary on the catalogue', function () {
    seedCatalogue(13);

    $html = Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->assertSee('Menampilkan')
        ->assertSee('Halaman berikutnya')
        ->assertSee('aria-current="page"', false)
        ->assertSee('wire:click="gotoPage(2', false)
        ->assertDontSee('Buku 13')
        ->html();

    expect($html)->toContain('rounded-2xl border border-line bg-white')
        ->and($html)->toContain('bg-brand-700');
});

it('moves to the second page of the catalogue', function () {
    seedCatalogue(13);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->call('gotoPage', 2, 'page')
        ->assertSet('paginators.page', 2)
        ->assertSee('Buku 13')
        ->assertDontSee('Buku 01');
});

it('hides the pagination when everything fits on one page', function () {
    makeBookWithCopies(1, ['title' => 'Satu-satunya', 'isbn' => '9786020000001']);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->assertDontSee('Navigasi halaman')
        ->assertDontSee('Halaman berikutnya');
});

it('returns to page one when a filter changes the result set', function () {
    seedCatalogue(13);
    $category = Category::query()->create(['name' => 'Sains']);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->call('gotoPage', 2, 'page')
        ->call('setCategory', (string) $category->getKey())
        ->assertSet('paginators.page', 1);
});

it('paginates the reading history with the same component', function () {
    $category = Category::query()->create(['name' => 'Riwayat']);

    collect(range(1, 11))->each(function (int $index) use ($category): void {
        $book = makeBookWithCopies(1, [
            'title' => 'Riwayat '.$index,
            'isbn' => sprintf('978603%07d', $index),
            'category_id' => $category->getKey(),
        ], [
            'status' => BookCopyStatus::Available,
            'inventory_number' => sprintf('INV-HS-%06d', $index),
            'barcode' => sprintf('BC-HS-%06d', $index),
        ]);

        $loan = Loan::factory()->create([
            'student_uuid' => IctAttendanceSchema::ACTIVE_UUID,
            'staff_id' => adminUser()->getKey(),
            'status' => LoanStatus::Completed,
            'borrowed_at' => now()->subDays(20),
            'due_date' => now()->subDays(13)->toDateString(),
            'returned_at' => now()->subDays($index),
        ]);

        LoanItem::create([
            'loan_id' => $loan->getKey(),
            'book_copy_id' => $book->copies()->first()->getKey(),
            'returned_at' => now()->subDays($index),
        ]);
    });

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.history')
        ->assertSee('Menampilkan')
        ->assertSee('pinjaman')
        ->assertSee('Riwayat 1')
        ->call('gotoPage', 2, 'page')
        ->assertSet('paginators.page', 2)
        ->assertSee('Riwayat 11');
});

it('uses the themed pagination classes and no default gray pagination', function () {
    seedCatalogue(13);

    $this->actingAs(studentPortalUser())
        ->get(route('siswa.books'))
        ->assertOk()
        ->assertSee('Navigasi halaman')
        ->assertDontSee('dark:bg-gray-800', false);
});

it('keeps the paginator working after a livewire page render', function () {
    seedCatalogue(13);

    $component = Livewire::actingAs(studentPortalUser())->test('siswa.books');

    $component->call('gotoPage', 2, 'page')->assertSee('Buku 13');
    $component->call('previousPage', 'page')->assertSee('Buku 01');
});

it('shows the total number of records in the summary', function () {
    seedCatalogue(13);

    Livewire::actingAs(studentPortalUser())
        ->test('siswa.books')
        ->assertSee('13')
        ->assertSee('buku');
});
