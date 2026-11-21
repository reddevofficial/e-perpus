<?php

namespace App\Exceptions;

use RuntimeException;

class StudentInactiveException extends RuntimeException
{
    public static function forName(string $name): self
    {
        return new self("Student {$name} is not active and cannot borrow library materials.");
    }
}
