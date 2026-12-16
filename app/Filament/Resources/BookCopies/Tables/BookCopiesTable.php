<?php

namespace App\Filament\Resources\BookCopies\Tables;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Models\BookCopy;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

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
                // Copies that already appear in a loan are kept forever so the
                // circulation history (and the open_copy_id guard) stays intact.
                DeleteAction::make()
                    ->visible(fn (BookCopy $record) => ! $record->hasLoanHistory()),
            ])
            ->toolbarActions([
                CreateAction::make(),
                BulkActionGroup::make([
                    BulkAction::make('deleteSelected')
                        ->label(__('fields.delete_selected'))
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription(__('fields.hint_copies_that_already_appear_in_a_loan_cannot_be_deleted'))
                        ->action(function (Collection $records) {
                            $deleted = 0;
                            $skipped = 0;

                            /** @var BookCopy $record */
                            foreach ($records as $record) {
                                if ($record->hasLoanHistory()) {
                                    $skipped++;

                                    continue;
                                }

                                $record->delete();
                                $deleted++;
                            }

                            Notification::make()
                                ->success()
                                ->title("{$deleted} eksemplar dihapus")
                                ->body($skipped > 0
                                    ? "{$skipped} eksemplar dilewati karena sudah memiliki riwayat peminjaman."
                                    : 'Semua eksemplar yang dipilih sudah dihapus.')
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
