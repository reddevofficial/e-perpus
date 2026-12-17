<?php

namespace App\Services\Catalogue;

use App\DTOs\BookMetadata;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Looks up a book by ISBN in open catalogues, the most reliable one first:
 *
 *  1. SIBI, the ministry's own list of school books (a local index);
 *  2. the publishers' own lists: Pustaka Imam Syafi'i (a local index), Andi,
 *     Elex Media of the Gramedia group, and Erlangga;
 *  3. Google Books, which knows most Indonesian trade books. With
 *     GOOGLE_BOOKS_API_KEY its current API is used, without one the two older
 *     public endpoints that still answer anonymously;
 *  4. Open Library, for what is left and for sharper covers;
 *  5. Indonesia OneSearch, the union catalogue of the national library
 *     (Perpusnas), when none of these knows the book;
 *  6. Gramedia.com, for a cover when there is none or only Google's thumbnail.
 *
 * Yudhistira's website turns automated visitors away, so it is not asked; its
 * books come from Google Books, with a cover from Gramedia.com.
 *
 * Perpusnas' own ISBN search sits behind a CAPTCHA, so the form only links to
 * it when OneSearch does not know the book either. Only the ISBN leaves this
 * application, and for Gramedia.com the title.
 */
class BookMetadataService
{
    private const TIMEOUT_SECONDS = 8;

    private const CONNECT_SECONDS = 3;

    private const MAX_COVER_BYTES = 4 * 1024 * 1024;

    /** Hosts a cover may be downloaded from; the URL comes out of somebody else's answer. */
    private const COVER_HOSTS = [
        'covers.openlibrary.org', 'books.google.com', 'www.erlangga.co.id',
        'andipublisher.com', 'img.elexmedia.id', 'cdn.gramedia.com', 'd28uhgd8q75f20.cloudfront.net',
        'static-sc.cloudapp.web.id', 'static.sc.cloudapp.web.id', 'files.cloudapp.web.id',
    ];

    /** Open Library uses three-letter language codes, the books table two-letter ones. */
    private const LANGUAGES = [
        'ind' => 'id', 'eng' => 'en', 'may' => 'ms', 'msa' => 'ms', 'ara' => 'ar', 'jpn' => 'ja', 'kor' => 'ko',
        'chi' => 'zh', 'ger' => 'de', 'fre' => 'fr', 'dut' => 'nl', 'spa' => 'es', 'jav' => 'jv', 'sun' => 'su',
    ];

    public function __construct(
        private readonly Isbn $isbn,
        private readonly SibiCatalogue $sibi,
        private readonly ImamSyafiiCatalogue $imamSyafii,
        private readonly AndiCatalogue $andi,
        private readonly GramediaCatalogue $gramedia,
        private readonly OneSearchCatalogue $oneSearch,
    ) {}

    public function normalizeIsbn(?string $isbn): ?string
    {
        return $this->isbn->normalize($isbn);
    }

    /**
     * Null when no catalogue knows the ISBN. Throws when that could not be
     * established because a catalogue did not answer.
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function find(string $isbn): ?BookMetadata
    {
        $cacheKey = "books:isbn:v5:{$isbn}";
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return new BookMetadata(...$cached);
        }

        $found = null;
        $failure = null;

        foreach ($this->catalogues() as $catalogue) {
            if ($found !== null && $this->isComplete($found)) {
                break;
            }

            try {
                $found = $this->combine($found, $catalogue($isbn));
            } catch (ConnectionException|RequestException $e) {
                Log::warning('Book catalogue did not answer', ['isbn' => $isbn, 'error' => $e->getMessage()]);
                $failure = $e;
            }
        }

        if ($found === null) {
            try {
                $found = $this->oneSearch->find($isbn);
            } catch (ConnectionException|RequestException $e) {
                Log::warning('Book catalogue did not answer', ['isbn' => $isbn, 'error' => $e->getMessage()]);
                $failure = $e;
            }
        }

        if ($found !== null && ($found->coverUrl === null || $this->isThumbnail($found->coverUrl))) {
            try {
                $cover = $this->gramedia->coverUrl($isbn, $found->title, $found->author);
                $found = $cover === null ? $found : new BookMetadata(...[...$found->toArray(), 'coverUrl' => $cover]);
            } catch (ConnectionException|RequestException $e) {
                Log::warning('Book catalogue did not answer', ['isbn' => $isbn, 'error' => $e->getMessage()]);
                $failure = $e;
            }
        }

        if ($found === null && $failure !== null) {
            throw $failure;
        }

        // An incomplete round is not cached, so the next try can do better.
        if ($found !== null && $failure === null) {
            Cache::put($cacheKey, $found->toArray(), now()->addDay());
        }

        return $found;
    }

    /**
     * Store the cover on the public disk and return its path. The name follows
     * the ISBN, so looking a book up twice never leaves a second file behind.
     */
    public function storeCover(string $isbn, ?string $url): ?string
    {
        if (blank($url) || ! $this->isAllowedCoverUrl($url)) {
            return null;
        }

        try {
            $response = Http::connectTimeout(self::CONNECT_SECONDS)->timeout(self::TIMEOUT_SECONDS)->get($url);
            $image = $response->successful() ? $response->body() : '';

            if ($image === '' || strlen($image) > self::MAX_COVER_BYTES) {
                return null;
            }

            $info = @getimagesizefromstring($image) ?: null;
            $extension = match ($info[2] ?? null) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_WEBP => 'webp',
                default => null,
            };

            // Catalogues answer with a tiny placeholder when they have no cover.
            if ($extension === null || $info[0] < 60) {
                return null;
            }

            $path = "book-covers/isbn-{$isbn}.{$extension}";

            return Storage::disk('public')->put($path, $image) ? $path : null;
        } catch (Throwable $e) {
            Log::warning('Book cover could not be stored', ['isbn' => $isbn, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @return list<callable(string): ?BookMetadata>
     */
    private function catalogues(): array
    {
        return array_values(array_filter([
            $this->sibi->find(...),
            $this->imamSyafii->find(...),
            $this->andi->find(...),
            $this->gramedia->find(...),
            $this->fromErlangga(...),
            filled(config('services.google_books.key')) ? $this->fromGoogleBooks(...) : $this->fromGoogleFeed(...),
            $this->fromOpenLibrary(...),
        ]));
    }

    /** Fill the gaps of the first answer, unless the next one describes another book. */
    private function combine(?BookMetadata $found, ?BookMetadata $next): ?BookMetadata
    {
        if ($found === null || $next === null) {
            return $found ?? $next;
        }

        if (! MetadataText::sameTitle($found->title, $next->title)) {
            return $found;
        }

        $combined = $found->mergedWith($next)->toArray();

        if ($next->coverUrl !== null && $this->isThumbnail($found->coverUrl)) {
            $combined['coverUrl'] = $next->coverUrl;
        }

        return new BookMetadata(...$combined);
    }

    /**
     * The product list on Erlangga's website. The page carries its data as JSON.
     * Older books are listed under their 10-digit ISBN, so the search uses the
     * nine digits both forms share and the result is compared in full.
     */
    private function fromErlangga(string $isbn): ?BookMetadata
    {
        if (! $this->isbn->isIndonesian($isbn)) {
            return null;
        }

        $isbn13 = $this->isbn->to13($isbn);
        $html = Http::connectTimeout(self::CONNECT_SECONDS)->timeout(self::TIMEOUT_SECONDS)
            ->get('https://www.erlangga.co.id/daftar-produk', ['search' => substr($isbn13, 3, 9)])
            ->throw()
            ->body();

        if (preg_match('~<script data-page="app" type="application/json">(.*?)</script>~s', $html, $match) !== 1) {
            return null;
        }

        foreach (data_get(json_decode($match[1], true), 'props.products.data') ?? [] as $book) {
            $listed = $this->isbn->normalize($book['isbn'] ?? null);
            $title = MetadataText::clean($book['title'] ?? null, 255);

            if ($listed === null || $title === null || $this->isbn->to13($listed) !== $isbn13) {
                continue;
            }

            $author = MetadataText::clean(explode(',', (string) ($book['author'] ?? ''))[0], 150);
            $cover = (string) ($book['cover_image_url'] ?? '');

            return new BookMetadata(
                title: $title,
                author: $author !== null && $author === mb_strtoupper($author) ? Str::title($author) : $author,
                publisher: MetadataText::publisher($book['publisher'] ?? null),
                publicationYear: MetadataText::year($book['published_date'] ?? null),
                pageCount: MetadataText::pages($book['pages_count'] ?? null),
                description: MetadataText::clean(strip_tags(str_replace(['</p>', '</li>', '<br>'], "\n", (string) ($book['synopsis'] ?? ''))), 5000),
                coverUrl: str_starts_with($cover, '/') ? "https://www.erlangga.co.id{$cover}" : ($cover ?: null),
            );
        }

        return null;
    }

    /**
     * Google Books without a key: one endpoint turns the ISBN into a volume id,
     * the other describes that volume.
     */
    private function fromGoogleFeed(string $isbn): ?BookMetadata
    {
        $lookup = Http::connectTimeout(self::CONNECT_SECONDS)->timeout(self::TIMEOUT_SECONDS)
            ->get('https://books.google.com/books', ['bibkeys' => "ISBN:{$isbn}", 'jscmd' => 'viewapi', 'callback' => 'x'])
            ->throw()
            ->body();

        if (preg_match('/books\?id=([\w-]+)/', $lookup, $match) !== 1) {
            return null;
        }

        $volume = $match[1];
        $response = Http::connectTimeout(self::CONNECT_SECONDS)->timeout(self::TIMEOUT_SECONDS)->get("https://www.google.com/books/feeds/volumes/{$volume}")->throw();
        $entry = @simplexml_load_string($response->body(), options: LIBXML_NONET);

        if ($entry === false) {
            return null;
        }

        $book = $entry->children('http://purl.org/dc/terms');
        $identifiers = array_map('strval', iterator_to_array($book->identifier, false));

        if (! in_array("ISBN:{$isbn}", $identifiers, true) || blank((string) $book->title[0])) {
            return null;
        }

        preg_match('/(\d+) pages/', implode(' ', iterator_to_array($book->format, false)), $pages);
        $hasCover = str_contains($response->body(), '/books/2008/thumbnail');

        return new BookMetadata(
            title: $this->title((string) $book->title[0], isset($book->title[1]) ? (string) $book->title[1] : null),
            author: MetadataText::clean((string) $book->creator[0], 150),
            publisher: MetadataText::publisher((string) $book->publisher[0]),
            publicationYear: MetadataText::year((string) $book->date[0]),
            pageCount: MetadataText::pages($pages[1] ?? null),
            language: $this->googleLanguage($isbn, (string) $book->language[0]),
            description: MetadataText::clean(strip_tags((string) $book->description[0]), 5000),
            coverUrl: $hasCover ? "https://books.google.com/books/content?id={$volume}&printsec=frontcover&img=1&zoom=1" : null,
        );
    }

    /** Google marks many Indonesian books as English; for those the form keeps its default. */
    private function googleLanguage(string $isbn, string $language): ?string
    {
        $language = MetadataText::clean(Str::before($language, '-'), 10);

        return $language === 'en' && $this->isbn->isIndonesian($isbn) ? null : $language;
    }

    private function fromOpenLibrary(string $isbn): ?BookMetadata
    {
        $key = "ISBN:{$isbn}";

        // "data" has the current author names but no language; "details" has the
        // language but can carry an outdated author, so only that is read from it.
        $responses = Http::pool(fn ($pool) => array_map(
            fn (string $format) => $pool->as($format)
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->get('https://openlibrary.org/api/books', ['bibkeys' => $key, 'format' => 'json', 'jscmd' => $format]),
            ['data', 'details'],
        ));

        if ($responses['data'] instanceof Throwable) {
            throw $responses['data'];
        }

        $book = $responses['data']->throw()->json()[$key] ?? null;

        if (! is_array($book) || blank($book['title'] ?? null)) {
            return null;
        }

        $details = $responses['details'] instanceof Response && $responses['details']->successful()
            ? ($responses['details']->json()[$key]['details'] ?? [])
            : [];
        $language = Str::afterLast((string) data_get($details, 'languages.0.key'), '/');

        return new BookMetadata(
            title: $this->title($book['title'], $book['subtitle'] ?? null),
            author: MetadataText::clean(data_get($book, 'authors.0.name'), 150),
            publisher: MetadataText::publisher(data_get($book, 'publishers.0.name')),
            publicationYear: MetadataText::year($book['publish_date'] ?? null),
            pageCount: MetadataText::pages($book['number_of_pages'] ?? null),
            language: self::LANGUAGES[$language] ?? null,
            coverUrl: data_get($book, 'cover.large'),
        );
    }

    private function fromGoogleBooks(string $isbn): ?BookMetadata
    {
        // The key goes in a header: in the URL it would end up in the log.
        $items = Http::withHeaders(['X-Goog-Api-Key' => (string) config('services.google_books.key')])
            ->acceptJson()
            ->timeout(self::TIMEOUT_SECONDS)
            ->get('https://www.googleapis.com/books/v1/volumes', ['q' => "isbn:{$isbn}", 'country' => 'ID'])
            ->throw()
            ->json('items') ?? [];

        // A search can also return near misses; keep the volume that carries this ISBN.
        $book = collect($items)->pluck('volumeInfo')->first(
            fn ($volume): bool => is_array($volume)
                && filled($volume['title'] ?? null)
                && in_array($isbn, array_column($volume['industryIdentifiers'] ?? [], 'identifier'), true),
        );

        if ($book === null) {
            return null;
        }

        $cover = data_get($book, 'imageLinks.thumbnail');

        return new BookMetadata(
            title: $this->title($book['title'], $book['subtitle'] ?? null),
            author: MetadataText::clean(data_get($book, 'authors.0'), 150),
            publisher: MetadataText::publisher($book['publisher'] ?? null),
            publicationYear: MetadataText::year($book['publishedDate'] ?? null),
            pageCount: MetadataText::pages($book['pageCount'] ?? null),
            language: $this->googleLanguage($isbn, (string) ($book['language'] ?? '')),
            description: MetadataText::clean(strip_tags((string) ($book['description'] ?? '')), 5000),
            coverUrl: is_string($cover) ? preg_replace('#^http://#', 'https://', $cover) : null,
        );
    }

    private function title(string $title, ?string $subtitle): ?string
    {
        return MetadataText::clean(filled($subtitle) ? "{$title}: {$subtitle}" : $title, 255);
    }

    /** Nothing left to ask for; the form has its own default for the language. */
    private function isComplete(BookMetadata $book): bool
    {
        return ! in_array(null, Arr::except($book->toArray(), 'language'), true) && ! $this->isThumbnail($book->coverUrl);
    }

    /** Google only has thumbnails. */
    private function isThumbnail(?string $coverUrl): bool
    {
        return parse_url((string) $coverUrl, PHP_URL_HOST) === 'books.google.com';
    }

    private function isAllowedCoverUrl(string $url): bool
    {
        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && in_array(parse_url($url, PHP_URL_HOST), self::COVER_HOSTS, true);
    }
}
