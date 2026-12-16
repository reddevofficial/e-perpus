<?php

namespace App\Filament\Resources\Publishers\Pages;

use App\Filament\Concerns\DeletesFromFormFooter;
use App\Filament\Resources\Publishers\PublisherResource;
use Filament\Resources\Pages\EditRecord;

class EditPublisher extends EditRecord
{
    use DeletesFromFormFooter;

    protected static string $resource = PublisherResource::class;
}
