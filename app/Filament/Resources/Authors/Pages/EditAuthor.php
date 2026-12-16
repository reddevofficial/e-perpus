<?php

namespace App\Filament\Resources\Authors\Pages;

use App\Filament\Concerns\DeletesFromFormFooter;
use App\Filament\Resources\Authors\AuthorResource;
use Filament\Resources\Pages\EditRecord;

class EditAuthor extends EditRecord
{
    use DeletesFromFormFooter;

    protected static string $resource = AuthorResource::class;
}
