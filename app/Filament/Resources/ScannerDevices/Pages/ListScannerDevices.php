<?php

namespace App\Filament\Resources\ScannerDevices\Pages;

use App\Filament\Resources\ScannerDevices\ScannerDeviceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScannerDevices extends ListRecords
{
    protected static string $resource = ScannerDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
