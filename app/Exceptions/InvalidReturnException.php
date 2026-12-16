<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidReturnException extends RuntimeException
{
    public static function noItemsSelected(): self
    {
        return new self('Pilih minimal satu eksemplar untuk dikembalikan.');
    }

    public static function alreadyReturned(string $inventoryNumber): self
    {
        return new self("Eksemplar {$inventoryNumber} sudah dikembalikan.");
    }

    public static function notPartOfLoan(string $inventoryNumber): self
    {
        return new self("Eksemplar {$inventoryNumber} bukan bagian dari peminjaman ini.");
    }
}
