<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidReturnException extends RuntimeException
{
    public static function noItemsSelected(): self
    {
        return new self('Select at least one copy to return.');
    }

    public static function alreadyReturned(string $inventoryNumber): self
    {
        return new self("Copy {$inventoryNumber} has already been returned.");
    }

    public static function notPartOfLoan(string $inventoryNumber): self
    {
        return new self("Copy {$inventoryNumber} is not part of this loan.");
    }
}
