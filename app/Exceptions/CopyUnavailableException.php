<?php

namespace App\Exceptions;

use RuntimeException;

class CopyUnavailableException extends RuntimeException
{
    public static function forInventoryNumbers(array $numbers): self
    {
        return new self(
            'Eksemplar berikut sudah tidak tersedia: '.implode(', ', $numbers).'. Muat ulang lalu coba lagi.'
        );
    }

    public static function notInRequest(): self
    {
        return new self('Satu atau lebih eksemplar yang dipilih bukan bagian dari peminjaman ini.');
    }
}
