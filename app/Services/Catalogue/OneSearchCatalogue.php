<?php

namespace App\Services\Catalogue;

use App\DTOs\BookMetadata;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Indonesia OneSearch, the union catalogue run by the national library
 * (Perpusnas). Unlike Perpusnas' own ISBN search it has no CAPTCHA.
 *
 * Its records come from many libraries that each write a book down their own
 * way, so several are read and the value most of them agree on is used. They hold
 * no cover, page count or description.
 */
class OneSearchCatalogue
{
    private const URL = 'https://onesearch.id';

    private const RECORDS = 5;

    private const CONNECT_SECONDS = 6;

    private const TIMEOUT_SECONDS = 10;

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
        $isbn10 = $this->isbn->to10($isbn13);

        $results = Http::connectTimeout(self::CONNECT_SECONDS)->timeout(self::TIMEOUT_SECONDS)
            ->get(self::URL.'/Search/Results', [
                'lookfor' => $isbn10 === null ? $isbn13 : "{$isbn13} OR {$isbn10}",
                'type' => 'ISN',
                'limit' => 10,
            ])
            ->throw()
            ->body();

        preg_match_all('~href="(/Record/[^"/?#]+)"~', $results, $matches);
        $paths = array_slice(array_values(array_unique($matches[1])), 0, self::RECORDS);

        if ($paths === []) {
            return null;
        }

        $responses = Http::pool(fn ($pool) => array_map(
            fn (string $path) => $pool->connectTimeout(self::CONNECT_SECONDS)->timeout(self::TIMEOUT_SECONDS)
                ->get(self::URL."{$path}/Export", ['style' => 'RIS']),
            $paths,
        ));
        $answers = array_filter($responses, fn ($response): bool => $response instanceof Response && $response->successful());

        if ($answers === []) {
            $response = reset($responses);

            throw $response instanceof Response ? $response->toException() ?? new ConnectionException('OneSearch did not answer.') : $response;
        }

        $records = array_filter(
            array_map(fn (Response $response): array => $this->parse($response->body()), $answers),
            fn (array $record): bool => filled($record['TI'] ?? null)
                && ($listed = $this->isbn->normalize($record['SN'] ?? null)) !== null
                && $this->isbn->to13($listed) === $isbn13,
        );

        return $this->agree($records);
    }

    /**
     * The first value of every tag in a RIS record.
     *
     * @return array<string, string>
     */
    private function parse(string $ris): array
    {
        preg_match_all('/^([A-Z][A-Z0-9])  - (.*)$/m', $ris, $lines, PREG_SET_ORDER);
        $record = [];

        foreach ($lines as [, $tag, $value]) {
            // Some libraries deliver their apostrophes escaped, more than once.
            $record[$tag] ??= trim(str_replace('\\', '', $value));
        }

        return $record;
    }

    /**
     * @param  array<int, array<string, string>>  $records
     */
    private function agree(array $records): ?BookMetadata
    {
        $title = $this->mostCommon(array_column($records, 'TI'));

        if ($title === null) {
            return null;
        }

        $same = array_filter($records, fn (array $record): bool => MetadataText::sameTitle($record['TI'], $title));

        return new BookMetadata(
            title: MetadataText::clean($title, 255),
            author: $this->mostCommon(array_map($this->authorName(...), array_column($same, 'AU'))),
            publisher: $this->mostCommon(array_map(MetadataText::publisher(...), array_column($same, 'PB'))),
            publicationYear: MetadataText::year($this->mostCommon(array_column($same, 'PY'))),
        );
    }

    /**
     * The value most records share, ignoring case and punctuation; the earliest
     * one when they are equally common.
     *
     * @param  array<int, ?string>  $values
     */
    private function mostCommon(array $values): ?string
    {
        $groups = [];

        foreach ($values as $value) {
            $key = MetadataText::comparable($value);

            if ($key !== '') {
                $groups[$key][] = $value;
            }
        }

        // The sort is stable, so the order of the search results decides a tie.
        uasort($groups, fn (array $one, array $other): int => count($other) <=> count($one));
        $group = reset($groups) ?: [];

        foreach ($group as $value) {
            if ($value !== mb_strtoupper($value) && $value !== mb_strtolower($value)) {
                return $value;
            }
        }

        return isset($group[0]) ? mb_convert_case($group[0], MB_CASE_TITLE) : null;
    }

    /** "Liye, Tere" as "Tere Liye", and "Budi Santoso, S.Pd." without the degree. */
    private function authorName(?string $name): ?string
    {
        $parts = array_map('trim', explode(',', (string) $name));
        $isDegree = preg_match('/^(S|M|Dr|Drs|Dra|Ir|Ph|A\.?\s?Md)\.?\s?\p{L}*\.|^(Dr|Drs|Dra|Ir|Ph\.?D|MM|MBA|SE|SH)\.?$/iu', $parts[1] ?? '') === 1;

        return MetadataText::clean(
            count($parts) === 2 && $parts[1] !== '' && ! $isDegree ? "{$parts[1]} {$parts[0]}" : $parts[0],
            150,
        );
    }
}
