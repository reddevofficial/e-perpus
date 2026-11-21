<?php

namespace App\Filament\Resources\ScannerDevices\Pages;

use App\Filament\Resources\ScannerDevices\ScannerDeviceResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CreateScannerDevice extends CreateRecord
{
    protected static string $resource = ScannerDeviceResource::class;

    public ?string $generatedPairingCode = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->generatedPairingCode = $data['pairing_code'];

        $data['pairing_code_hash'] = Hash::make($data['pairing_code']);
        $data['created_by'] = Auth::id();
        unset($data['pairing_code']);

        return $data;
    }

    protected function afterCreate(): void
    {
        Notification::make()
            ->success()
            ->title('Scanner device registered')
            ->body("Enter code {$this->record->code} and PIN {$this->generatedPairingCode} on the tablet at /scanner. The PIN is shown only once.")
            ->persistent()
            ->send();
    }
}
