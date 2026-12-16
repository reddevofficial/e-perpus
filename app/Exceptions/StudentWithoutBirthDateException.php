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
        return new self("Database absensi tidak memiliki tanggal lahir untuk {$name}, sehingga password akun tidak dapat dibuat.");
    }
}
