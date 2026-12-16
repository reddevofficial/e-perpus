<?php

namespace App\Filament\Resources\Books\Tables;

use App\Enums\BookCopyStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class BooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_image')
                    ->label(__('fields.cover'))
                    ->height(48)
                    ->width(36)
                    ->toggleable(),
                TextColumn::make('title')
                    ->label(__('fields.title'))
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->description(fn ($record) => $record->author?->name),
                TextColumn::make('isbn')
                    ->label(__('fields.isbn'))
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label(__('fields.category'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('publisher.name')
                    ->label(__('fields.publisher'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('available_copies_count')
                    ->counts('availableCopies')
                    ->label(__('fields.available'))
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('copies_count')
                    ->counts('copies')
                    ->label(__('fields.copies')),
                TextColumn::make('publication_year')
                    ->label(__('fields.year'))
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('title')
            ->filters([
                SelectFilter::make('category_id')
                    ->relationship('category', 'name')
                    ->label(__('fields.category'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('author_id')
                    ->relationship('author', 'name')
                    ->label(__('fields.author'))
                    ->searchable(),
                SelectFilter::make('availability')
                    ->label(__('fields.availability'))
                    ->options([
                        'available' => 'Ada eksemplar tersedia',
                        'none' => 'Tidak ada eksemplar tersedia',
                    ])
                    ->query(function ($query, array $data) {
                        if (($data['value'] ?? null) === 'available') {
                            $query->whereHas('copies', fn ($q) => $q->where('status', BookCopyStatus::Available));
                        }

                        if (($data['value'] ?? null) === 'none') {
                            $query->whereDoesntHave('copies', fn ($q) => $q->where('status', BookCopyStatus::Available));
                        }
                    }),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
