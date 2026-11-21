<?php

namespace App\Exceptions;

use RuntimeException;

class AttendanceDatabaseUnavailableException extends RuntimeException
{
    public static function unavailable(?string $reason = null): self
    {
        return new self(
            'The school attendance database is currently unavailable. Student identity cannot be verified.'
            .($reason ? " ({$reason})" : '')
        );
    }
}
