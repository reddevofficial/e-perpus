<?php

namespace App\Filament\Resources\ScannerDevices\Schemas;

use App\Models\ScannerDevice;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ScannerDeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Device')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(100)
                            ->helperText('For example: Front Desk Tablet.'),
                        TextInput::make('code')
                            ->required()
                            ->maxLength(40)
                            ->unique(ignoreRecord: true)
                            ->default(fn () => ScannerDevice::generateCode())
                            ->helperText('Device identifier entered on the tablet.'),
                        TextInput::make('location')
                            ->maxLength(150),
                        TextInput::make('pairing_code')
                            ->label('Pairing PIN')
                            ->password()
                            ->revealable()
                            ->length(6)
                            ->required(fn (string $operation) => $operation === 'create')
                            ->helperText(fn (string $operation) => $operation === 'edit'
                                ? 'Leave blank to keep the current PIN. Fill in to issue a new one.'
                                : 'Six digits entered once on the tablet to pair it.'),
                        Toggle::make('is_active')
                            ->label('Device may submit scans')
                            ->default(true),
                    ]),
            ]);
    }
}
