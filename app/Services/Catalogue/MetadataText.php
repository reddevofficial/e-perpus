<?php

namespace App\Services\Catalogue;

/**
 * Turns the loose values of public catalogues into values the books table takes.
 */
final class MetadataText
{
    public static function clean(mixed $value, int $limit): ?string
    {
        $value = is_string($value) ? html_entity_decode($value, ENT_QUOTES | ENT_HTML5) : '';
        $value = trim((string) preg_replace('/[^\S\n]+/u', ' ', $value));

        return $value === '' || $value === '-' ? null : mb_substr($value, 0, $limit);
    }

    /** Without the company form, so "PT Gramedia" and "Gramedia", or "Penerbit Andi" and "Andi", stay one publisher. */
    public static function publisher(mixed $value): ?string
    {
        $value = self::clean($value, 150);

        return $value === null ? null : self::clean((string) preg_replace('/^((PT|CV)\.?|Penerbit)\s+/i', '', $value), 150);
    }

    public static function year(mixed $date): ?int
    {
        if (preg_match('/\b(1\d{3}|20\d{2})\b/', (string) $date, $match) !== 1) {
            return null;
        }

        return (int) $match[1] <= (int) date('Y') + 1 ? (int) $match[1] : null;
    }

    public static function pages(mixed $pages): ?int
    {
        $pages = (int) $pages;

        return $pages >= 1 && $pages <= 10000 ? $pages : null;
    }

    /** The page count in notations like "xviii+206" and "112 Halaman". */
    public static function lastNumber(mixed $pages): ?int
    {
        preg_match_all('/\d+/', (string) $pages, $numbers);

        return self::pages(end($numbers[0]));
    }

    /** The first of several authors, as the books table holds one. */
    public static function firstAuthor(mixed $authors): ?string
    {
        return self::clean(preg_split('/,|;|&|\s+dan\s+/i', (string) $authors)[0], 150);
    }

    /** Lower case, with every run of punctuation and spaces as one space. */
    public static function comparable(mixed $text): string
    {
        return trim((string) preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower((string) $text)));
    }

    /** Whether two catalogues mean the same book; some ISBNs are registered for two. */
    public static function sameTitle(?string $one, ?string $other): bool
    {
        [$one, $other] = [self::comparable($one), self::comparable($other)];

        if ($one === '' || $other === '') {
            return false;
        }

        similar_text($one, $other, $percent);

        return $percent >= 60 || str_starts_with($one, $other) || str_starts_with($other, $one);
    }
}
