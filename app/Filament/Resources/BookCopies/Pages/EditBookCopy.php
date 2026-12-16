<?php

namespace App\Filament\Resources\BookCopies\Pages;

use App\Filament\Concerns\DeletesFromFormFooter;
use App\Filament\Resources\BookCopies\BookCopyResource;
use Filament\Resources\Pages\EditRecord;

class EditBookCopy extends EditRecord
{
    use DeletesFromFormFooter;

    protected static string $resource = BookCopyResource::class;
}
