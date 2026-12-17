<?php

namespace App\Services\Catalogue;

use App\DTOs\BookMetadata;
use Dom\HTMLDocument;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Books of Pustaka Imam Syafi'i, from the publisher's own shop.
 *
 * The shop cannot be searched by ISBN, but it is small (some 250 pages), so it is
 * kept as a local index, refreshed by `library:sync-imam-syafii-catalogue`.
 */
class ImamSyafiiCatalogue
{
    private const SITEMAP = 'https://pustakaimamsyafii.com/sitemap.xml';

    private const INDEX = 'catalogues/imam-syafii.json';

    private const PAGES_AT_ONCE = 4;

    public function __construct(
        private readonly Isbn $isbn,
    ) {}

    public function find(string $isbn): ?BookMetadata
    {
        $index = Storage::disk('local')->json(self::INDEX) ?? [];
        $book = $index[$this->isbn->to13($isbn)] ?? null;

        return is_array($book) ? new BookMetadata(...$book) : null;
    }

    /**
     * Read every page of the shop and replace the index. The old index stays
     * when anything goes wrong.
     *
     * @return int number of books in the index
     */
    public function refresh(): int
    {
        $sitemap = Http::timeout(30)->get(self::SITEMAP)->throw()->body();
        preg_match_all('~<loc>\s*(https://pustakaimamsyafii\.com/[^<\s]+\.html)\s*</loc>~', $sitemap, $matches);

        $found = [];

        foreach (array_chunk(array_unique($matches[1]), self::PAGES_AT_ONCE) as $urls) {
            $pages = Http::pool(fn ($pool) => array_map(
                fn (string $url) => $pool->timeout(30)->retry(2, 500, throw: false)->get($url),
                $urls,
            ));

            foreach ($pages as $page) {
                if (! $page instanceof Response) {
                    throw $page;
                }

                // The sitemap still lists a few pages that were taken down.
                if ($page->notFound()) {
                    continue;
                }

                [$isbn, $book] = $this->read($page->throw()->body()) ?? [null, null];

                if ($isbn !== null) {
                    $found[$isbn][$book->title] = $book->toArray();
                }
            }
        }

        // An ISBN entered for two different books could fill in the wrong one.
        $index = array_map(fn (array $books): array => reset($books), array_filter($found, fn (array $books): bool => count($books) === 1));

        if ($index === []) {
            throw new RuntimeException("Pustaka Imam Syafi'i returned no books.");
        }

        if (! Storage::disk('local')->put(self::INDEX, json_encode($index, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))) {
            throw new RuntimeException("The Pustaka Imam Syafi'i index could not be written.");
        }

        return count($index);
    }

    /**
     * Null for pages that are not a book with a valid ISBN.
     *
     * @return array{0: string, 1: BookMetadata}|null
     */
    private function read(string $html): ?array
    {
        $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $features = [];

        foreach ($page->querySelectorAll('.ty-product-feature') as $feature) {
            $label = trim((string) $feature->querySelector('.ty-product-feature__label')?->textContent, " :\n\r\t");
            $value = $feature->querySelector('.ty-product-feature__multiple-item') ?? $feature->querySelector('.ty-product-feature__value');
            $features[$label] ??= trim((string) $value?->textContent);
        }

        $isbn = $this->isbn->normalize($features['ISBN'] ?? null);
        $title = MetadataText::clean($page->querySelector('h1')?->textContent, 255);

        if ($isbn === null || $title === null) {
            return null;
        }

        $meta = fn (string $property): ?string => $page->querySelector("meta[property=\"og:{$property}\"]")?->getAttribute('content');

        return [$this->isbn->to13($isbn), new BookMetadata(
            title: $title,
            author: MetadataText::clean($features['Penulis'] ?? null, 150),
            publisher: "Pustaka Imam Syafi'i",
            publicationYear: MetadataText::year($features['Tahun Terbit'] ?? null),
            pageCount: MetadataText::lastNumber($features['Jumlah Halaman'] ?? null),
            description: MetadataText::clean($meta('description'), 5000),
            coverUrl: $meta('image'),
        )];
    }
}
