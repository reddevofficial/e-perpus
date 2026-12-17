<?php

namespace App\Services\Catalogue;

/**
 * Reading and checking ISBN-10 and ISBN-13 numbers.
 */
class Isbn
{
    /** The ISBN without spaces and dashes, or null when its check digit is wrong. */
    public function normalize(?string $isbn): ?string
    {
        $isbn = strtoupper((string) preg_replace('/[^0-9Xx]+/', '', (string) $isbn));

        if (preg_match('/^97[89]\d{10}$/', $isbn) === 1) {
            return $this->checkDigit13(substr($isbn, 0, 12)) === $isbn[12] ? $isbn : null;
        }

        if (preg_match('/^\d{9}[\dX]$/', $isbn) === 1) {
            $sum = 0;

            foreach (str_split($isbn) as $position => $digit) {
                $sum += ($digit === 'X' ? 10 : (int) $digit) * (10 - $position);
            }

            return $sum % 11 === 0 ? $isbn : null;
        }

        return null;
    }

    /** The 13-digit form of a normalised ISBN. */
    public function to13(string $isbn): string
    {
        if (strlen($isbn) === 13) {
            return $isbn;
        }

        $digits = '978'.substr($isbn, 0, 9);

        return $digits.$this->checkDigit13($digits);
    }

    /** The 10-digit form of an ISBN-13; only the 978 range has one. */
    public function to10(string $isbn13): ?string
    {
        if (! str_starts_with($isbn13, '978')) {
            return null;
        }

        $digits = substr($isbn13, 3, 9);
        $sum = 0;

        foreach (str_split($digits) as $position => $digit) {
            $sum += (int) $digit * (10 - $position);
        }

        $check = (11 - $sum % 11) % 11;

        return $digits.($check === 10 ? 'X' : $check);
    }

    /** Whether the number was issued in Indonesia. */
    public function isIndonesian(string $isbn): bool
    {
        return preg_match('/^978(602|623|634|979)/', $this->to13($isbn)) === 1;
    }

    private function checkDigit13(string $digits): string
    {
        $sum = 0;

        foreach (str_split($digits) as $position => $digit) {
            $sum += (int) $digit * ($position % 2 === 0 ? 1 : 3);
        }

        return (string) ((10 - $sum % 10) % 10);
    }
}
