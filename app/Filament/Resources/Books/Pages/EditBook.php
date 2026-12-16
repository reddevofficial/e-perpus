<?php

namespace App\Filament\Resources\Books\Pages;

use App\Filament\Concerns\DeletesFromFormFooter;
use App\Filament\Resources\Books\BookResource;
use Filament\Resources\Pages\EditRecord;

class EditBook extends EditRecord
{
    use DeletesFromFormFooter;

    protected static string $resource = BookResource::class;
}
