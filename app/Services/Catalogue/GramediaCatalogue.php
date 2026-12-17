<?php

namespace App\Services\Catalogue;

use App\DTOs\BookMetadata;
use Dom\HTMLDocument;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The Gramedia group, in two parts.
 *
 * Elex Media Komputindo's website can be searched by ISBN. Gramedia.com cannot,
 * its public search (https://www.gramedia.com/llms.txt) leaves the ISBN empty, so
 * it only supplies the cover of a book whose title and author are known already.
 * It sells other publishers too, Yudhistira among them.
 */
class GramediaCatalogue
{
    /** Number blocks issued to Elex Media Komputindo. */
    private const ELEX_PREFIXES = ['97860200', '97860202', '97860204', '97862300', '97897920', '97897927'];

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

        if (! Str::startsWith($isbn13, self::ELEX_PREFIXES)) {
            return null;
        }

        $results = HTMLDocument::createFromString(
            $this->get('https://elexmedia.id/search', ['type' => 'isbn', 'term' => $isbn13, 'bilingual' => '']),
            LIBXML_NOERROR,
        );
        $url = (string) $results->querySelector('#list-ajax a.productImg')?->getAttribute('href');

        return str_starts_with($url, 'https://elexmedia.id/products/')
            ? $this->readElex($this->get($url), $isbn13)
            : null;
    }

    /**
     * A cover that certainly belongs to the book: its file is named after the
     * ISBN, or it is the only product with this title and author.
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function coverUrl(string $isbn, ?string $title, ?string $author): ?string
    {
        if (blank($title) || ! $this->isbn->isIndonesian($isbn)) {
            return null;
        }

        $products = collect(
            Http::acceptJson()->connectTimeout(3)->timeout(8)
                ->get('https://www.gramedia.com/ai/search', ['q' => Str::before($title, ':'), 'size' => 20])
                ->throw()
                ->json('results'),
        )->filter(fn ($product): bool => is_array($product) && filled($product['image'] ?? null));

        $named = $products->first(fn (array $product): bool => str_contains($product['image'], $this->isbn->to13($isbn)));

        if ($named !== null) {
            return $named['image'];
        }

        $same = $products->filter(
            fn (array $product): bool => MetadataText::comparable($product['title'] ?? null) === MetadataText::comparable($title)
                && filled($author)
                && MetadataText::comparable($product['author'] ?? null) === MetadataText::comparable($author),
        );

        return $same->count() === 1 ? $same->first()['image'] : null;
    }

    private function readElex(string $html, string $isbn13): ?BookMetadata
    {
        $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $details = [];

        foreach ($page->querySelectorAll('#info li') as $item) {
            [$label, $value] = array_pad(explode(':', $item->textContent, 2), 2, '');
            $details[trim($label)] = trim($value);
        }

        $listed = $this->isbn->normalize($details['ISBN cetak'] ?? null);
        $title = MetadataText::clean($page->querySelector('h1.rproTitle')?->textContent, 255);

        if ($listed === null || $title === null || $this->isbn->to13($listed) !== $isbn13) {
            return null;
        }

        $synopsis = array_map(
            fn ($paragraph): string => trim($paragraph->textContent),
            iterator_to_array($page->querySelectorAll('#synopsis p'), false),
        );

        return new BookMetadata(
            title: $title === mb_strtoupper($title) ? Str::title($title) : $title,
            author: MetadataText::firstAuthor($details['Penulis'] ?? null),
            publisher: 'Elex Media Komputindo',
            publicationYear: MetadataText::year($details['Tanggal Terbit'] ?? null),
            pageCount: MetadataText::lastNumber($details['Halaman'] ?? null),
            description: MetadataText::clean(implode("\n", array_filter($synopsis)), 5000),
            coverUrl: $page->querySelector('meta[property="og:image"]')?->getAttribute('content'),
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
