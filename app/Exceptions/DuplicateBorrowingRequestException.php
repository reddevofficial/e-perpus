<?php

namespace App\Exceptions;

use App\Models\BorrowingRequest;
use RuntimeException;

class DuplicateBorrowingRequestException extends RuntimeException
{
    public function __construct(
        public readonly BorrowingRequest $existingRequest,
        string $message = '',
    ) {
        parent::__construct($message ?: 'Siswa ini sudah punya permintaan peminjaman yang menunggu.');
    }
}
