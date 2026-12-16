<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Services\Student\StudentAccountService;
use Tests\Support\IctAttendanceSchema;

/**
 * The book detail page: hero facts, specification block, reading progress and
 * the “more from this category” strip.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    $this->student = app(StudentAccountService::class)->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID);
    $this->actingAs($this->student);
});

it('lays out the book facts and specification block', function () {
    $category = Category::factory()->create(['name' => 'Filsafat']);
    $author = Author::factory()->create(['name' => 'Henry Manampiring']);
    $publisher = Publisher::factory()->create(['name' => 'GPU']);

    $book = makeBookWithCopies(2, [
        'title' => 'Filosofi Teras',
        'author_id' => $author->getKey(),
        'publisher_id' => $publisher->getKey(),
        'category_id' => $category->getKey(),
        'publication_year' => 2018,
        'page_count' => 320,
        'isbn' => '9786024125796',
        'description' => 'Panduan hidup tenang ala Stoa.',
    ]);

    $this->get(route('siswa.books.show', $book))
        ->assertOk()
        ->assertSee('Filosofi Teras')
        ->assertSee('oleh Henry Manampiring')
        ->assertSee('Spesifikasi')
        ->assertSee('Penerbit')
        ->assertSee('GPU')
        ->assertSee('Tahun terbit')
        ->assertSee('2018')
        ->assertSee('9786024125796')
        ->assertSee('Ketersediaan')
        ->assertSee('Tersedia 2 dari 2 eksemplar')
        ->assertSee('Tersedia di rak')
        ->assertSee('Panduan hidup tenang ala Stoa.');
});

it('shows other books from the same category only', function () {
    $category = Category::factory()->create();
    $other = Category::factory()->create();

    $book = makeBookWithCopies(1, ['title' => 'Buku Utama', 'category_id' => $category->getKey()]);
    makeBookWithCopies(1, ['title' => 'Saudara Sekategori', 'category_id' => $category->getKey()]);
    makeBookWithCopies(1, ['title' => 'Buku Kategori Lain', 'category_id' => $other->getKey()]);

    $html = $this->get(route('siswa.books.show', $book))->assertOk()->getContent();

    expect($html)->toContain('Buku lain di kategori ini');

    // Only the category strip is checked here: the bottom recommendations may
    // legitimately include other categories as a fallback.
    $strip = substr(
        $html,
        strpos($html, 'Buku lain di kategori ini'),
        strpos($html, 'Rekomendasi buku terkait') - strpos($html, 'Buku lain di kategori ini'),
    );

    expect($strip)
        ->toContain('Saudara Sekategori')
        ->not->toContain('Buku Kategori Lain');
});

it('hides the related strip for a book without a category', function () {
    $book = makeBookWithCopies(1, ['title' => 'Tanpa Kategori', 'category_id' => null]);

    $this->get(route('siswa.books.show', $book))
        ->assertOk()
        ->assertSee('Tanpa Kategori')
        ->assertDontSee('Buku lain di kategori ini', false);
});

it('adds related recommendations at the bottom of the page', function () {
    $author = Author::factory()->create();
    $category = Category::factory()->create();

    $book = makeBookWithCopies(1, [
        'title' => 'Buku Utama',
        'author_id' => $author->getKey(),
        'category_id' => $category->getKey(),
    ]);

    $sameAuthor = makeBookWithCopies(1, ['title' => 'Karya Penulis Sama', 'author_id' => $author->getKey()]);
    $sameCategory = makeBookWithCopies(1, ['title' => 'Kategori Sama Lain', 'category_id' => $category->getKey()]);

    $response = $this->get(route('siswa.books.show', $book))->assertOk();

    $html = $response->getContent();

    // The recommendation block sits below the category strip and repeats no book.
    $recommendations = substr($html, strpos($html, 'Rekomendasi buku terkait'));

    expect($html)->toContain('Rekomendasi buku terkait')
        ->and($recommendations)->toContain(route('siswa.books.show', $sameAuthor))
        ->and($recommendations)->not->toContain(route('siswa.books.show', $book));

    $response->assertSee('Karya Penulis Sama')
        ->assertSee('Kategori Sama Lain');
});

it('never recommends the current book and stays empty without other titles', function () {
    $book = makeBookWithCopies(1, ['title' => 'Satu-satunya Buku']);

    $this->get(route('siswa.books.show', $book))
        ->assertOk()
        ->assertSee('Satu-satunya Buku')
        ->assertDontSee('Rekomendasi buku terkait', false);
});

it('keeps the book strips four across so the cards are not narrow', function () {
    $author = Author::factory()->create();
    $book = makeBookWithCopies(1, ['author_id' => $author->getKey(), 'title' => 'Buku Utama']);
    makeBookWithCopies(1, ['author_id' => $author->getKey(), 'title' => 'Karya Lain']);

    $html = $this->get(route('siswa.books.show', $book))->assertOk()->getContent();

    // Same density as the catalogue: two rows of four, never five or six narrow
    // columns (which made each card look elongated).
    expect($html)
        ->toContain('sm:gap-4 lg:grid-cols-4')
        ->not->toContain('lg:grid-cols-5')
        ->not->toContain('xl:grid-cols-6');
});

it('renders the recommendation section in Indonesian', function () {
    $author = Author::factory()->create();
    $book = makeBookWithCopies(1, ['author_id' => $author->getKey(), 'title' => 'Buku Utama']);
    makeBookWithCopies(1, ['author_id' => $author->getKey(), 'title' => 'Karya Lain']);

    $this->get(route('siswa.books.show', $book))
        ->assertOk()
        ->assertSee('Rekomendasi buku terkait')
        ->assertDontSee('Related recommendations');
});

it('renders the specification labels in Indonesian', function () {
    $book = makeBookWithCopies(1, ['title' => 'Filosofi Teras']);

    $this->get(route('siswa.books.show', $book))
        ->assertOk()
        ->assertSee('Spesifikasi')
        ->assertSee('Ketersediaan')
        ->assertSee('Tersedia di rak')
        ->assertDontSee('On the shelf');
});
