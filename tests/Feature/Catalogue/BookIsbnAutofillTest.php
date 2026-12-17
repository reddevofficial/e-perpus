<?php

use App\Filament\Resources\Books\Pages\CreateBook;
use App\Filament\Resources\Books\Pages\EditBook;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Services\Catalogue\BookMetadataService;
use App\Services\Catalogue\GramediaCatalogue;
use App\Services\Catalogue\ImamSyafiiCatalogue;
use App\Services\Catalogue\SibiCatalogue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

const HUJAN_ISBN = '9786020324784';

/** One Open Library record, answered to both formats the service asks for. */
function fakeOpenLibrary(array $book = []): void
{
    $image = imagecreatetruecolor(200, 300);
    ob_start();
    imagejpeg($image);
    $cover = ob_get_clean();

    Http::fake([
        'www.erlangga.co.id/*' => Http::response(''),
        'www.gramedia.com/*' => Http::response(['results' => []]),
        'onesearch.id/Search/*' => Http::response(''),
        'books.google.com/books?*' => Http::response('x({});'),
        'openlibrary.org/api/books*jscmd=details*' => Http::response(['ISBN:'.HUJAN_ISBN => [
            'details' => ['languages' => [['key' => '/languages/ind']], 'authors' => [['name' => 'Penulis usang']]],
        ]]),
        'openlibrary.org/api/books*' => Http::response(['ISBN:'.HUJAN_ISBN => [
            'title' => 'Hujan',
            'authors' => [['name' => 'Tere Liye']],
            'publishers' => [['name' => 'Gramedia Pustaka Utama']],
            'publish_date' => 'Apr 16, 2018',
            'number_of_pages' => 320,
            'cover' => ['large' => 'https://covers.openlibrary.org/b/id/1-L.jpg'],
            ...$book,
        ]]),
        'covers.openlibrary.org/*' => Http::response($cover, 200, ['Content-Type' => 'image/jpeg']),
    ]);
}

beforeEach(function () {
    Http::preventStrayRequests();
    Storage::fake('public');
    Storage::fake('local');
    config(['services.google_books.key' => null]);
    $this->actingAs(librarianUser());
});

it('fills the form from the ISBN and saves the book', function () {
    fakeOpenLibrary();

    Livewire::test(CreateBook::class)
        ->set('data.isbn', '978-602-03-2478-4')
        ->assertSet('data.title', 'Hujan')
        ->assertSet('data.publication_year', 2018)
        ->assertSet('data.page_count', 320)
        ->assertSet('data.language', 'id')
        ->call('create')
        ->assertHasNoFormErrors();

    $book = Book::sole();

    expect($book->author->name)->toBe('Tere Liye')
        ->and($book->publisher->name)->toBe('Gramedia Pustaka Utama')
        ->and($book->cover_image)->toBe('book-covers/isbn-'.HUJAN_ISBN.'.jpg');
    Storage::disk('public')->assertExists($book->cover_image);
});

it('reuses an existing author and publisher', function () {
    fakeOpenLibrary();
    $author = Author::factory()->create(['name' => 'Tere Liye']);
    $publisher = Publisher::factory()->create(['name' => 'Gramedia Pustaka Utama']);

    Livewire::test(CreateBook::class)
        ->set('data.isbn', HUJAN_ISBN)
        ->assertSet('data.author_id', $author->getKey())
        ->assertSet('data.publisher_id', $publisher->getKey());
});

it('keeps what the librarian typed', function () {
    fakeOpenLibrary();

    Livewire::test(CreateBook::class)
        ->set('data.title', 'Hujan (edisi sekolah)')
        ->set('data.isbn', HUJAN_ISBN)
        ->assertSet('data.title', 'Hujan (edisi sekolah)')
        ->assertSet('data.page_count', 320);
});

it('clears the data of the previous book when the corrected ISBN is unknown', function () {
    fakeOpenLibrary();

    Livewire::test(CreateBook::class)
        ->set('data.isbn', HUJAN_ISBN)
        ->set('data.page_count', 300)
        ->set('data.isbn', '9789792248616')
        ->assertSet('data.title', null)
        ->assertSet('data.page_count', 300);
});

it('does not overwrite a book that is being edited', function () {
    fakeOpenLibrary();
    $book = Book::factory()->create(['isbn' => null, 'title' => 'Judul asli', 'page_count' => null]);

    Livewire::test(EditBook::class, ['record' => $book->getKey()])
        ->set('data.isbn', HUJAN_ISBN)
        ->assertSet('data.title', 'Judul asli')
        ->assertSet('data.page_count', 320);
});

it('asks no catalogue for a mistyped or already registered ISBN', function (string $isbn) {
    Http::fake();
    Book::factory()->create(['isbn' => HUJAN_ISBN]);

    Livewire::test(CreateBook::class)
        ->set('data.isbn', $isbn)
        ->assertNotified();

    Http::assertNothingSent();
})->with(['mistyped' => '9786020324785', 'registered' => HUJAN_ISBN]);

it('leaves the form usable when the catalogue is down', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    Livewire::test(CreateBook::class)
        ->set('data.isbn', HUJAN_ISBN)
        ->assertNotified(__('fields.isbn_unavailable'))
        ->assertSet('data.title', null);
});

it('puts Google Books first when a key is set and keeps the key out of the URL', function () {
    config(['services.google_books.key' => 'rahasia']);
    Http::fake([
        'www.erlangga.co.id/*' => Http::response(''),
        'www.gramedia.com/*' => Http::response(['results' => []]),
        'www.googleapis.com/*' => Http::response(['items' => [
            ['volumeInfo' => ['title' => 'Buku lain', 'industryIdentifiers' => [['identifier' => '9780000000000']]]],
            ['volumeInfo' => ['title' => 'Hujan', 'description' => '<p>Tentang melupakan.</p>', 'language' => 'id', 'industryIdentifiers' => [['identifier' => HUJAN_ISBN]]]],
        ]]),
        'openlibrary.org/*' => Http::response(['ISBN:'.HUJAN_ISBN => ['title' => 'HUJAN', 'number_of_pages' => 320]]),
    ]);

    $metadata = app(BookMetadataService::class)->find(HUJAN_ISBN);

    expect($metadata->title)->toBe('Hujan')
        ->and($metadata->description)->toBe('Tentang melupakan.')
        ->and($metadata->pageCount)->toBe(320);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'rahasia'));
});

it('only downloads covers from the catalogues', function () {
    Http::fake();

    expect(app(BookMetadataService::class)->storeCover(HUJAN_ISBN, 'https://192.168.80.46/x.jpg'))->toBeNull();
    Http::assertNothingSent();
});

it('finds an Indonesian book through Google without a key and ignores another book under the same ISBN', function () {
    Http::fake([
        'www.erlangga.co.id/*' => Http::response(''),
        'books.google.com/books?*' => Http::response('x({"ISBN:'.HUJAN_ISBN.'":{"info_url":"https://books.google.com/books?id=ExA6zwEACAAJ\\u0026source=gbs"}});'),
        'www.gramedia.com/*' => Http::response(['results' => []]),
        'www.google.com/books/feeds/volumes/ExA6zwEACAAJ' => Http::response(
            "<?xml version='1.0'?><entry xmlns='http://www.w3.org/2005/Atom' xmlns:dc='http://purl.org/dc/terms'>"
            .'<dc:title>Hujan</dc:title><dc:creator>Tere-Liye</dc:creator><dc:publisher>PT Gramedia Pustaka Utama</dc:publisher>'
            .'<dc:date>2016</dc:date><dc:format>318 pages</dc:format><dc:format>book</dc:format><dc:language>en</dc:language>'
            .'<dc:identifier>ISBN:'.HUJAN_ISBN.'</dc:identifier></entry>',
        ),
        'openlibrary.org/*' => Http::response(['ISBN:'.HUJAN_ISBN => ['title' => 'Kota yang bernama', 'number_of_pages' => 265, 'cover' => ['large' => 'https://covers.openlibrary.org/b/id/9-L.jpg']]]),
    ]);
    $author = Author::factory()->create(['name' => 'Tere Liye']);

    Livewire::test(CreateBook::class)
        ->set('data.isbn', HUJAN_ISBN)
        ->assertSet('data.title', 'Hujan')
        ->assertSet('data.author_id', $author->getKey())
        ->assertSet('data.page_count', 318)
        ->assertSet('data.language', 'id')
        ->assertSet('data.cover_image', fn ($cover) => blank($cover));

    expect(Publisher::sole()->name)->toBe('Gramedia Pustaka Utama');
});

it('indexes school books and leaves out ISBNs entered for two books', function () {
    $row = fn (string $isbn, string $title): array => [
        'isbn' => $isbn, 'title' => $title, 'writer' => 'Siti Aminah, Budi', 'publisher' => 'Pusat Perbukuan',
        'published_year' => '0000-00-00', 'edition' => '2018', 'language' => 'Indonesia', 'image' => '',
    ];
    Http::fake([
        '*/getTextBooks*' => Http::response(['results' => [
            $row('978-602-03-2478-4', 'Buku Interaktif Bahasa Indonesia Kelas X'),
            $row('978-602-03-2478-4', 'Bahasa Indonesia Kelas X'),
            $row('978-979-22-4861-6', 'Sejarah Kelas XI'),
            $row('978-979-22-4861-6', 'Sejarah Kelas XII'),
        ]]),
        '*' => Http::response(['results' => []]),
    ]);

    $this->artisan('library:sync-sibi-catalogue')->assertSuccessful();

    $book = app(SibiCatalogue::class)->find(HUJAN_ISBN);

    expect($book->title)->toBe('Bahasa Indonesia Kelas X')
        ->and($book->author)->toBe('Siti Aminah')
        ->and($book->publicationYear)->toBe(2018)
        ->and(app(SibiCatalogue::class)->find('9789792248616'))->toBeNull();
});

it('reads Erlangga books that are listed under their 10-digit ISBN', function () {
    $products = ['props' => ['products' => ['data' => [
        ['isbn' => '0045100160', 'title' => 'Another book'],
        ['isbn' => '9794629456', 'title' => 'CERDAS BERHITUNG JL.3', 'author' => 'NUR FAJARIYAH      ', 'publisher' => 'Erlangga', 'published_date' => '2008-01-01', 'pages_count' => 220],
    ]]]];
    Http::fake([
        'www.erlangga.co.id/*' => Http::response('<script data-page="app" type="application/json">'.json_encode($products).'</script>'),
        'www.gramedia.com/*' => Http::response(['results' => []]),
        'books.google.com/books?*' => Http::response('x({});'),
        'openlibrary.org/*' => Http::response([]),
    ]);

    $book = app(BookMetadataService::class)->find('9789794629451');

    expect($book->title)->toBe('CERDAS BERHITUNG JL.3')
        ->and($book->author)->toBe('Nur Fajariyah')
        ->and($book->publicationYear)->toBe(2008)
        ->and($book->pageCount)->toBe(220);
});

/** Catalogues that do not know the book, so one publisher can be looked at alone. */
function fakeOtherCatalogues(): void
{
    Http::fake([
        'www.erlangga.co.id/*' => Http::response(''),
        'books.google.com/books?*' => Http::response('x({});'),
        'openlibrary.org/*' => Http::response([]),
        'www.gramedia.com/*' => Http::response(['results' => []]),
    ]);
}

it('reads Andi books, also those listed under their 10-digit ISBN', function () {
    Http::fake([
        'andipublisher.com/produk/filter*' => Http::response('<a href="https://andipublisher.com/produk/detail/mikrobiologi">x</a>'),
        'andipublisher.com/produk/detail/mikrobiologi' => Http::response(
            '<img class="main-img" src="https://andipublisher.com/images/barang/a b.jpg"><h4 class="title">Mikrobiologi Industri+CD/200042510</h4>'
            .'<table id="spek"><tr><td>Tahun Terbit</td></tr><tr><td>2011</td></tr><tr><td>Penulis</td></tr><tr><td>Nur Hidayat, Sri Suhartini</td></tr>'
            .'<tr><td>ISBN</td></tr><tr><td>979-763-533-3</td></tr><tr><td>Halaman</td></tr><tr><td>xviii+206</td></tr></table>',
        ),
    ]);
    fakeOtherCatalogues();

    $book = app(BookMetadataService::class)->find('9789797635336');

    expect($book->title)->toBe('Mikrobiologi Industri')
        ->and($book->author)->toBe('Nur Hidayat')
        ->and($book->publisher)->toBe('Andi')
        ->and($book->publicationYear)->toBe(2011)
        ->and($book->pageCount)->toBe(206)
        ->and($book->coverUrl)->toBe('https://andipublisher.com/images/barang/a%20b.jpg');
    Http::assertSent(fn ($request) => str_contains($request->url(), 'keyword=979-763-533'));
});

it('reads Elex Media books', function () {
    Http::fake([
        'elexmedia.id/search*' => Http::response(
            '<a class="productImg" href="https://elexmedia.id/products/1/iklan"></a>'
            .'<div id="list-ajax"><a class="productImg" href="https://elexmedia.id/products/2/tokyo-aliens-09"></a></div>',
        ),
        'elexmedia.id/products/2/*' => Http::response(
            '<meta property="og:image" content="https://img.elexmedia.id/a.png"><h1 class="rproTitle">TOKYO ALIENS 09</h1>'
            .'<div id="synopsis"><p>Jilid sembilan.</p></div>'
            .'<ul id="info"><li>Penulis: Naoe</li><li>ISBN cetak: 9786230080920</li><li>Tanggal Terbit: 10 Desember 2025</li><li>Halaman: 200</li></ul>',
        ),
    ]);
    fakeOtherCatalogues();

    $book = app(BookMetadataService::class)->find('9786230080920');

    expect($book->title)->toBe('Tokyo Aliens 09')
        ->and($book->author)->toBe('Naoe')
        ->and($book->publisher)->toBe('Elex Media Komputindo')
        ->and($book->publicationYear)->toBe(2025)
        ->and($book->pageCount)->toBe(200)
        ->and($book->description)->toBe('Jilid sembilan.');
});

it('indexes the shop of Pustaka Imam Syafii', function () {
    $feature = fn (string $label, string $value): string => '<div class="ty-product-feature"><div class="ty-product-feature__label"><span>'.$label.' </span></div>'
        .'<div class="ty-product-feature__value"><ul><li class="ty-product-feature__multiple-item"> '.$value.' </li></ul></div></div>';
    Http::fake([
        'pustakaimamsyafii.com/sitemap.xml' => Http::response(
            '<loc>https://pustakaimamsyafii.com/fiqih.html</loc><loc>https://pustakaimamsyafii.com/dzikir.html</loc><loc>https://pustakaimamsyafii.com/hilang.html</loc>',
        ),
        'pustakaimamsyafii.com/fiqih.html' => Http::response('<h1>Fiqih</h1>'),
        'pustakaimamsyafii.com/hilang.html' => Http::response('', 404),
        'pustakaimamsyafii.com/dzikir.html' => Http::response(
            '<h1><bdi>Dzikir Pagi Petang</bdi></h1>'.$feature('Penulis', 'Yazid bin Abdul Qadir Jawas')
            .$feature('ISBN', '979-3536-32-2').$feature('Jumlah Halaman', '112 Halaman'),
        ),
    ]);

    $this->artisan('library:sync-imam-syafii-catalogue')->assertSuccessful();

    $book = app(ImamSyafiiCatalogue::class)->find('9793536322');

    expect($book->title)->toBe('Dzikir Pagi Petang')
        ->and($book->author)->toBe('Yazid bin Abdul Qadir Jawas')
        ->and($book->pageCount)->toBe(112);
});

it('takes a cover from Gramedia.com only when it certainly belongs to the book', function (array $products, ?string $cover) {
    Http::fake(['www.gramedia.com/*' => Http::response(['results' => $products])]);

    expect(app(GramediaCatalogue::class)->coverUrl(HUJAN_ISBN, 'Hujan', 'Tere Liye'))->toBe($cover);
})->with([
    'file named after the ISBN' => [[['title' => 'Hujan (Baru)', 'author' => 'X', 'image' => 'https://cdn.gramedia.com/'.HUJAN_ISBN.'.jpg']], 'https://cdn.gramedia.com/'.HUJAN_ISBN.'.jpg'],
    'same title and author' => [[['title' => 'HUJAN', 'author' => 'TERE LIYE', 'image' => 'https://cdn.gramedia.com/a.jpg']], 'https://cdn.gramedia.com/a.jpg'],
    'another author' => [[['title' => 'Hujan', 'author' => 'Lain', 'image' => 'https://cdn.gramedia.com/a.jpg']], null],
    'two editions' => [[
        ['title' => 'Hujan', 'author' => 'Tere Liye', 'image' => 'https://cdn.gramedia.com/a.jpg'],
        ['title' => 'Hujan', 'author' => 'Tere Liye', 'image' => 'https://cdn.gramedia.com/b.jpg'],
    ], null],
]);

it('falls back to the union catalogue of Perpusnas and uses what its libraries agree on', function () {
    $ris = fn (string $title, string $author, string $year, string $isbn = HUJAN_ISBN) => Http::response(
        "TY  - BOOK\r\nTI  - {$title}\r\nAU  - {$author}\r\nPB  - PT Gramedia Pustaka Utama\r\nPY  - {$year}\r\nSN  - {$isbn}\r\nER  - \r\n",
    );
    Http::fake([
        'onesearch.id/Search/*' => Http::response(
            '<a href="/Record/a.1">x</a><a href="/Record/a.1/Save">x</a><a href="/Record/b.2">x</a><a href="/Record/c.3">x</a><a href="/Record/d.4">x</a>',
        ),
        'onesearch.id/Record/a.1/*' => $ris('HUJAN', 'Liye, Tere', '2016'),
        'onesearch.id/Record/b.2/*' => $ris('Hujan', 'Tere Liye', '2018'),
        'onesearch.id/Record/c.3/*' => $ris('Hujan', 'TERE LIYE', '2016'),
        'onesearch.id/Record/d.4/*' => $ris('Buku lain', 'Orang lain', '2001', '9789792248616'),
    ]);
    fakeOtherCatalogues();

    $book = app(BookMetadataService::class)->find(HUJAN_ISBN);

    expect($book->title)->toBe('Hujan')
        ->and($book->author)->toBe('Tere Liye')
        ->and($book->publisher)->toBe('Gramedia Pustaka Utama')
        ->and($book->publicationYear)->toBe(2016);
});

it('drops the previous book when the catalogues are down for the next ISBN', function () {
    fakeOpenLibrary();
    $form = Livewire::test(CreateBook::class)
        ->set('data.isbn', HUJAN_ISBN)
        ->assertSet('data.page_count', 320);

    Http::swap(new Factory);
    Http::fake(fn () => throw new ConnectionException('timeout'));

    $form->set('data.isbn', '9789792248616')
        ->assertNotified(__('fields.isbn_unavailable'))
        ->assertSet('data.title', null)
        ->assertSet('data.page_count', null);
});
