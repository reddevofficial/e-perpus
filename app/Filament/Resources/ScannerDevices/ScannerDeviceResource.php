<?php

namespace App\Filament\Resources\ScannerDevices;

use App\Filament\Resources\ScannerDevices\Pages\CreateScannerDevice;
use App\Filament\Resources\ScannerDevices\Pages\EditScannerDevice;
use App\Filament\Resources\ScannerDevices\Pages\ListScannerDevices;
use App\Filament\Resources\ScannerDevices\Schemas\ScannerDeviceForm;
use App\Filament\Resources\ScannerDevices\Tables\ScannerDevicesTable;
use App\Models\ScannerDevice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ScannerDeviceResource extends Resource
{
    protected static ?string $model = ScannerDevice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Scanner Devices';

    public static function form(Schema $schema): Schema
    {
        return ScannerDeviceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScannerDevicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScannerDevices::route('/'),
            'create' => CreateScannerDevice::route('/create'),
            'edit' => EditScannerDevice::route('/{record}/edit'),
        ];
    }
}
