<?php

namespace App\Filament\Resources\BorrowingRequests\Pages;

use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListBorrowingRequests extends ListRecords
{
    protected static string $resource = BorrowingRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
