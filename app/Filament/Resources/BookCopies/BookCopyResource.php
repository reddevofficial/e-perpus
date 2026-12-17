<?php

namespace App\Filament\Resources\BookCopies;

use App\Filament\Concerns\FindsTrashedRecords;
use App\Filament\Resources\BookCopies\Pages\CreateBookCopy;
use App\Filament\Resources\BookCopies\Pages\EditBookCopy;
use App\Filament\Resources\BookCopies\Pages\ListBookCopies;
use App\Filament\Resources\BookCopies\Schemas\BookCopyForm;
use App\Filament\Resources\BookCopies\Tables\BookCopiesTable;
use App\Models\BookCopy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BookCopyResource extends Resource
{
    use FindsTrashedRecords;

    protected static ?string $model = BookCopy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    public static function getNavigationGroup(): ?string
    {
        return __('panel.groups.master_data');
    }

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'inventory_number';

    protected static int $globalSearchResultsLimit = 8;

    /** @return array<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['inventory_number', 'book.title'];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('book');
    }

    /** @return array<string, string> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return array_filter([
            __('fields.book') => $record->book?->title,
            __('fields.status') => $record->status?->getLabel(),
        ]);
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.nav.book_copies');
    }

    public static function getModelLabel(): string
    {
        return __('panel.labels.book_copy.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.labels.book_copy.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return BookCopyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BookCopiesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookCopies::route('/'),
            'create' => CreateBookCopy::route('/create'),
            'edit' => EditBookCopy::route('/{record}/edit'),
        ];
    }
}
