<?php

namespace App\Filament\Resources\BookCopies\Tables;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BookCopiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('inventory_number')
                    ->label('Inventory')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('book.title')
                    ->label('Book')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('book.isbn')
                    ->label('ISBN')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('condition')
                    ->badge(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('loan_items_count')
                    ->counts('loanItems')
                    ->label('Lent'),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('inventory_number')
            ->filters([
                SelectFilter::make('status')
                    ->options(BookCopyStatus::class),
                SelectFilter::make('condition')
                    ->options(BookCondition::class),
                SelectFilter::make('book')
                    ->relationship('book', 'title')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
