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
                    ->label('Cover')
                    ->height(48)
                    ->width(36)
                    ->toggleable(),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->description(fn ($record) => $record->author?->name),
                TextColumn::make('isbn')
                    ->label('ISBN')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->badge()
                    ->sortable(),
                TextColumn::make('publisher.name')
                    ->label('Publisher')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('available_copies_count')
                    ->counts('availableCopies')
                    ->label('Available')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('copies_count')
                    ->counts('copies')
                    ->label('Copies'),
                TextColumn::make('publication_year')
                    ->label('Year')
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('title')
            ->filters([
                SelectFilter::make('category_id')
                    ->relationship('category', 'name')
                    ->label('Category')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('author_id')
                    ->relationship('author', 'name')
                    ->label('Author')
                    ->searchable(),
                SelectFilter::make('availability')
                    ->label('Availability')
                    ->options([
                        'available' => 'Has available copies',
                        'none' => 'No available copies',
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
