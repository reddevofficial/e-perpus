<?php

namespace App\Filament\Resources\BorrowingRequests\Pages;

use App\Filament\Concerns\ScansStudentCards;
use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use Filament\Resources\Pages\ListRecords;

/**
 * Pending borrowing request list. A scanned student card becomes a request
 * here once staff choose "Pinjam Buku".
 */
class ListBorrowingRequests extends ListRecords
{
    use ScansStudentCards;

    protected static string $resource = BorrowingRequestResource::class;
}
