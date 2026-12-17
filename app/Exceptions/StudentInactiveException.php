<?php

namespace App\Exceptions;

use RuntimeException;

class StudentInactiveException extends RuntimeException
{
    public static function forName(string $name): self
    {
        return new self("Siswa {$name} tidak aktif dan tidak dapat meminjam bahan pustaka.");
    }

    public static function accountInTrash(string $name): self
    {
        return new self("Akun {$name} ada di Sampah. Pulihkan dulu di menu Pengguna.");
    }
}
