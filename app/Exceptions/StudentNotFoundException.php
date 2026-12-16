<?php

namespace App\Exceptions;

use RuntimeException;

class StudentNotFoundException extends RuntimeException
{
    public static function forUuid(string $uuid): self
    {
        return new self("Tidak ada siswa yang cocok dengan kartu identitas yang dipindai ({$uuid}).");
    }
}
