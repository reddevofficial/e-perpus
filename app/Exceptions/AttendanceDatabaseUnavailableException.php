<?php

namespace App\Exceptions;

use RuntimeException;

class AttendanceDatabaseUnavailableException extends RuntimeException
{
    public static function unavailable(?string $reason = null): self
    {
        return new self(
            'Database absensi sekolah sedang tidak tersedia. Identitas siswa tidak dapat diverifikasi.'
            .($reason ? " ({$reason})" : '')
        );
    }
}
