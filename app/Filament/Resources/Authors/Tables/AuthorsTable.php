<?php

namespace App\Filament\Resources\Authors\Tables;

use App\Filament\Actions\Trash;
use Filament\Actions\CreateAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuthorsTable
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
                TextColumn::make('bio')
                    ->label(__('fields.bio'))
                    ->limit(60)
                    ->toggleable(),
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
