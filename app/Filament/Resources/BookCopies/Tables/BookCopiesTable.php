<?php

namespace App\Filament\Resources\BookCopies\Tables;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Filament\Actions\Trash;
use Filament\Actions\CreateAction;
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
                    ->label(__('fields.inventory_number'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('book.title')
                    ->label(__('fields.book'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('book.isbn')
                    ->label(__('fields.isbn'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('condition')
                    ->label(__('fields.condition'))
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('fields.status'))
                    ->badge(),
                TextColumn::make('notes')
                    ->label(__('fields.notes'))
                    ->limit(60)
                    ->placeholder('—')
                    ->wrap(),
                Trash::deletedAtColumn(),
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
                Trash::filter(),
            ])
            ->recordActions(Trash::recordActions())
            ->toolbarActions([
                CreateAction::make(),
                ...Trash::toolbarActions(),
            ]);
    }
}
