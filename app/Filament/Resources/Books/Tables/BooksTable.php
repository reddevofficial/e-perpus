<?php

namespace App\Filament\Resources\Books\Tables;

use App\Enums\BookCopyStatus;
use App\Models\Book;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class BooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_image')
                    ->label(__('fields.cover'))
                    ->disk('public')
                    ->defaultImageUrl(fn (Book $record): string => self::printedCover($record))
                    ->extraImgAttributes(['alt' => '', 'loading' => 'lazy', 'class' => 'rounded-sm'])
                    ->height(48)
                    ->width(36)
                    ->toggleable(),
                TextColumn::make('title')
                    ->label(__('fields.title'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where('title', 'like', "%{$search}%")
                        ->orWhereHas('author', fn (Builder $query) => $query->where('name', 'like', "%{$search}%")))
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
                TextColumn::make('textbook_classes')
                    ->label(__('fields.textbook'))
                    ->state(fn (Book $record): array => match (true) {
                        ! $record->is_textbook => [],
                        blank($record->textbook_classes) => [__('fields.textbook_every_class')],
                        default => $record->textbook_classes,
                    })
                    ->placeholder('—')
                    ->badge()
                    ->toggleable(),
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
            ->searchPlaceholder(__('fields.search_books'))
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
                TernaryFilter::make('is_textbook')
                    ->label(__('fields.textbook'))
                    ->trueLabel(__('fields.textbook_only'))
                    ->falseLabel(__('fields.textbook_none')),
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
                CreateAction::make(),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /** A plain bound book with the first letter of its title, for a book without a cover. */
    private static function printedCover(Book $record): string
    {
        $letter = e(Str::upper(Str::substr(trim((string) $record->title), 0, 1)));

        return 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 48"><path fill="#a8dcc8" d="M0 0h36v48H0z"/>'
            .'<path stroke="#0f2a28" stroke-opacity=".45" d="M5 6.5h26M5 9.5h26"/>'
            .'<text x="18" y="33" text-anchor="middle" font-family="Instrument Sans,system-ui,sans-serif" font-size="18" font-weight="600" fill="#0f2a28">'
            .$letter.'</text></svg>',
        );
    }
}
