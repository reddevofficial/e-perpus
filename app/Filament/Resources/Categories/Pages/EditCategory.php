<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Concerns\DeletesFromFormFooter;
use App\Filament\Resources\Categories\CategoryResource;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    use DeletesFromFormFooter;

    protected static string $resource = CategoryResource::class;
}
