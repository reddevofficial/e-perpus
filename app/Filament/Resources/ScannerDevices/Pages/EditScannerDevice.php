<?php

namespace App\Filament\Resources\ScannerDevices\Pages;

use App\Filament\Resources\ScannerDevices\ScannerDeviceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;

class EditScannerDevice extends EditRecord
{
    protected static string $resource = ScannerDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (filled($data['pairing_code'] ?? null)) {
            $data['pairing_code_hash'] = Hash::make($data['pairing_code']);
        }

        unset($data['pairing_code']);

        return $data;
    }
}
