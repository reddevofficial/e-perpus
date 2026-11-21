<?php

namespace App\Exceptions;

use RuntimeException;

class CopyUnavailableException extends RuntimeException
{
    public static function forInventoryNumbers(array $numbers): self
    {
        return new self(
            'These copies are no longer available: '.implode(', ', $numbers).'. Refresh and try again.'
        );
    }

    public static function notInRequest(): self
    {
        return new self('One or more selected copies do not belong to this loan.');
    }
}
