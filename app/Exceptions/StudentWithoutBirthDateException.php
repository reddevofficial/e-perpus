<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when a student account cannot be provisioned because the attendance
 * database has no usable date of birth (the account password source).
 */
class StudentWithoutBirthDateException extends RuntimeException
{
    public static function forStudent(string $name): self
    {
        return new self("The attendance database has no date of birth for {$name}, so no account password can be derived.");
    }
}
