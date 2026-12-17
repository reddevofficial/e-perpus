<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Filament\Actions\Trash;
use Filament\Actions\CreateAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('books_count')
                    ->counts('books')
                    ->label(__('fields.books'))
                    ->badge(),
                TextColumn::make('description')
                    ->label(__('fields.description'))
                    ->limit(60)
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
