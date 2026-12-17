<?php

namespace App\Filament\Resources\Publishers\Tables;

use App\Filament\Actions\Trash;
use Filament\Actions\CreateAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PublishersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('city')
                    ->label(__('fields.city'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('books_count')
                    ->counts('books')
                    ->label(__('fields.books'))
                    ->badge(),
                Trash::deletedAtColumn(),
            ])
            ->defaultSort('name')
            ->filters([
                Trash::filter(),
            ])
            ->recordActions(Trash::recordActions())
            ->toolbarActions([
                CreateAction::make(),
                ...Trash::toolbarActions(),
            ]);
    }
}
