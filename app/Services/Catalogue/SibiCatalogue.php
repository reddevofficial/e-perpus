<?php

namespace App\Services\Catalogue;

use App\DTOs\BookMetadata;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * School books from SIBI (buku.kemendikdasmen.go.id), the open catalogue of the
 * ministry of education.
 *
 * Its API cannot search by ISBN and answers slowly, so the whole catalogue (some
 * 1,700 titles) is kept as a local index, refreshed by
 * `library:sync-sibi-catalogue`. Looking a book up never leaves this server.
 */
class SibiCatalogue
{
    private const API = 'https://api.buku.cloudapp.web.id/api/catalogue';

    private const LISTS = ['getPenggerakTextBooks', 'getTextBooks', 'getNonTextBooks'];

    private const INDEX = 'catalogues/sibi.json';

    private const LANGUAGES = ['indonesia' => 'id', 'inggris' => 'en', 'bahasa inggris' => 'en', 'jepang' => 'ja'];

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
     * Download the catalogue and replace the index. The old index stays when
     * anything goes wrong.
     *
     * @return int number of books in the index
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function refresh(): int
    {
        $found = [];

        foreach (self::LISTS as $list) {
            $rows = Http::acceptJson()->timeout(90)
                ->get(self::API."/{$list}", ['limit' => 5000, 'offset' => 0])
                ->throw()
                ->json('results');

            foreach (is_array($rows) ? $rows : [] as $row) {
                $isbn = $this->isbn->normalize($row['isbn'] ?? null);
                $title = MetadataText::clean($row['title'] ?? null, 255);

                // "Buku Interaktif" is the app version of a printed book, under the same ISBN.
                if ($isbn !== null && $title !== null && ! str_starts_with($title, 'Buku Interaktif')) {
                    $found[$this->isbn->to13($isbn)][$title] ??= $this->metadata($title, $row);
                }
            }
        }

        if ($found === []) {
            throw new RuntimeException('SIBI returned no books.');
        }

        // Some ISBNs are entered for two different books; guessing would fill in the wrong one.
        $index = array_map(
            fn (array $books): array => reset($books)->toArray(),
            array_filter($found, fn (array $books): bool => count($books) === 1),
        );

        if (! Storage::disk('local')->put(self::INDEX, json_encode($index, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))) {
            throw new RuntimeException('The SIBI index could not be written.');
        }

        return count($index);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function metadata(string $title, array $row): BookMetadata
    {
        return new BookMetadata(
            title: $title,
            author: MetadataText::clean(explode(',', (string) ($row['writer'] ?? ''))[0], 150),
            publisher: MetadataText::publisher($row['publisher'] ?? null),
            // The edition is often the year itself.
            publicationYear: MetadataText::year($row['published_year'] ?? null) ?? MetadataText::year($row['edition'] ?? null),
            language: self::LANGUAGES[mb_strtolower(trim((string) ($row['language'] ?? '')))] ?? null,
            description: MetadataText::clean(strip_tags((string) ($row['description'] ?? '')), 5000),
            coverUrl: is_string($row['image'] ?? null) && $row['image'] !== '' ? str_replace(' ', '%20', $row['image']) : null,
        );
    }
}
