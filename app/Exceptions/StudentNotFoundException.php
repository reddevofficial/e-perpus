<?php

namespace App\Exceptions;

use RuntimeException;

class StudentNotFoundException extends RuntimeException
{
    public static function forUuid(string $uuid): self
    {
        return new self("No student matches the scanned identity card ({$uuid}).");
    }
}
