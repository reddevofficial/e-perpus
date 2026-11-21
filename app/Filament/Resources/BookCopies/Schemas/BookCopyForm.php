<?php

namespace App\Filament\Resources\BookCopies\Schemas;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Models\Book;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BookCopyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('book_id')
                    ->label('Book')
                    ->relationship('book', 'title')
                    ->getOptionLabelFromRecordUsing(fn (Book $record) => trim(($record->isbn ? "[{$record->isbn}] " : '').$record->title))
                    ->searchable(['title', 'isbn'])
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('inventory_number')
                    ->label('Inventory number')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                TextInput::make('barcode')
                    ->maxLength(64)
                    ->unique(ignoreRecord: true),
                Select::make('condition')
                    ->options(BookCondition::class)
                    ->default(BookCondition::Good->value)
                    ->required(),
                Select::make('status')
                    ->options(BookCopyStatus::class)
                    ->default(BookCopyStatus::Available->value)
                    ->required()
                    ->helperText('Borrowing changes this automatically; set maintenance or lost manually.'),
                Textarea::make('notes')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
