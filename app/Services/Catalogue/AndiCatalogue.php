<?php

namespace App\Services\Catalogue;

use App\DTOs\BookMetadata;
use Dom\HTMLDocument;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Books of Penerbit Andi, from the publisher's own website.
 *
 * The site lists every ISBN with its dashes, older books in the 10-digit form.
 * The search therefore uses the dashed middle part that both forms share.
 */
class AndiCatalogue
{
    /** Number blocks issued to Andi, as they are written on the site. */
    private const PREFIXES = ['623-01', '979-29', '979-533', '979-731', '979-763'];

    private const MAX_RESULTS = 3;

    public function __construct(
        private readonly Isbn $isbn,
    ) {}

    /**
     * @throws ConnectionException
     * @throws RequestException
     */
    public function find(string $isbn): ?BookMetadata
    {
        $isbn13 = $this->isbn->to13($isbn);
        $keyword = $this->keyword($isbn13);

        if ($keyword === null) {
            return null;
        }

        $results = $this->get('https://andipublisher.com/produk/filter', ['keyword' => $keyword]);
        preg_match_all('~href="(https://andipublisher\.com/produk/detail/[^"\'\s]+)"~', $results, $matches);

        foreach (array_slice(array_values(array_unique($matches[1])), 0, self::MAX_RESULTS) as $url) {
            $book = $this->read($this->get($url), $isbn13);

            if ($book !== null) {
                return $book;
            }
        }

        return null;
    }

    private function keyword(string $isbn13): ?string
    {
        $digits = substr($isbn13, 3, 9);

        foreach (self::PREFIXES as $prefix) {
            $block = str_replace('-', '', $prefix);

            if (str_starts_with($isbn13, '978') && str_starts_with($digits, $block)) {
                return $prefix.'-'.substr($digits, strlen($block));
            }
        }

        return null;
    }

    private function read(string $html, string $isbn13): ?BookMetadata
    {
        $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        // Labels and values alternate, each in a row of its own.
        $cells = array_map(
            fn ($cell): string => trim($cell->textContent),
            iterator_to_array($page->querySelectorAll('#spek td'), false),
        );
        $details = [];

        foreach (array_chunk($cells, 2) as $pair) {
            $details[$pair[0]] = $pair[1] ?? '';
        }

        $listed = $this->isbn->normalize($details['ISBN'] ?? null);
        // Some titles end in "+CD/201858254", an internal stock number.
        $title = MetadataText::clean(preg_replace('~\s*(\+\s*cd)?/\d{6,}\s*$~i', '', (string) $page->querySelector('h4.title')?->textContent), 255);

        if ($listed === null || $title === null || $this->isbn->to13($listed) !== $isbn13) {
            return null;
        }

        $cover = (string) $page->querySelector('img.main-img')?->getAttribute('src');

        return new BookMetadata(
            title: $title,
            author: MetadataText::firstAuthor($details['Penulis'] ?? null),
            publisher: 'Andi',
            publicationYear: MetadataText::year($details['Tahun Terbit'] ?? null),
            pageCount: MetadataText::lastNumber($details['Halaman'] ?? null),
            coverUrl: $cover !== '' ? str_replace(' ', '%20', $cover) : null,
        );
    }

    /**
     * @param  array<string, string>  $query
     */
    private function get(string $url, array $query = []): string
    {
        return Http::connectTimeout(3)->timeout(8)->get($url, $query ?: null)->throw()->body();
    }
}
