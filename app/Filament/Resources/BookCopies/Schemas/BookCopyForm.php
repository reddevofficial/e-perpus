<?php

namespace App\Filament\Resources\BookCopies\Schemas;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class BookCopyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('book_id')
                    ->label(__('fields.book'))
                    ->relationship('book', 'title', fn (Builder $query, ?BookCopy $record): Builder => $query->where(fn (Builder $query) => $query
                        ->whereNull('books.deleted_at')
                        ->orWhere('books.id', $record?->book_id)))
                    ->getOptionLabelFromRecordUsing(fn (Book $record) => trim(($record->isbn ? "[{$record->isbn}] " : '').$record->title))
                    ->searchable(['title', 'isbn'])
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('inventory_number')
                    ->label(__('fields.inventory_number'))
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                Select::make('condition')
                    ->label(__('fields.condition'))
                    ->options(BookCondition::class)
                    ->default(BookCondition::Good->value)
                    ->required(),
                Select::make('status')
                    ->label(__('fields.status'))
                    ->options(BookCopyStatus::class)
                    ->default(BookCopyStatus::Available->value)
                    ->required()
                    ->disabled(fn (?BookCopy $record) => (bool) $record?->hasOpenLoan())->helperText(fn (?BookCopy $record) => $record?->hasOpenLoan()
                        ? 'Eksemplar ini sedang dipinjam. Catat pengembaliannya dulu; status lalu berubah otomatis.'
                        : 'Status berubah otomatis saat peminjaman; atur perbaikan atau hilang secara manual.'),
                Textarea::make('notes')
                    ->label(__('fields.notes'))
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
