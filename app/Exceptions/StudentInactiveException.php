<?php

namespace App\Exceptions;

use RuntimeException;

class StudentInactiveException extends RuntimeException
{
    public static function forName(string $name): self
    {
        return new self("Siswa {$name} tidak aktif dan tidak dapat meminjam bahan pustaka.");
    }
}
