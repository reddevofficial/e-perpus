<?php

namespace App\Filament\Resources\BorrowingRequests;

use App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests;
use App\Filament\Resources\BorrowingRequests\Pages\ViewBorrowingRequest;
use App\Filament\Resources\BorrowingRequests\Tables\BorrowingRequestsTable;
use App\Models\BorrowingRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class BorrowingRequestResource extends Resource
{
    protected static ?string $model = BorrowingRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getNavigationGroup(): ?string
    {
        return __('panel.groups.circulation');
    }

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'request_number';

    protected static int $globalSearchResultsLimit = 8;

    /** @return array<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['request_number', 'student_name_snapshot', 'student_number_snapshot'];
    }

    /** @return array<string, string> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return array_filter([
            __('fields.student') => $record->student_name_snapshot,
            __('fields.class') => $record->student_class_snapshot,
        ]);
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.nav.borrowing_requests');
    }

    public static function getModelLabel(): string
    {
        return __('panel.labels.borrowing_request.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.labels.borrowing_request.plural');
    }

    public static function table(Table $table): Table
    {
        return BorrowingRequestsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        // Requests are only created by verified QR scans.
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = BorrowingRequest::query()->pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBorrowingRequests::route('/'),
            'view' => ViewBorrowingRequest::route('/{record}'),
        ];
    }
}
