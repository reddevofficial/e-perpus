<?php

namespace App\Filament\Resources\BorrowingRequests\Tables;

use App\Enums\BorrowingRequestStatus;
use App\Filament\Resources\BorrowingRequests\Actions\CancelBorrowingRequestAction;
use App\Filament\Resources\BorrowingRequests\Actions\CreateBorrowingRequestFromCardAction;
use App\Filament\Resources\BorrowingRequests\Actions\ProcessBorrowingRequestAction;
use App\Filament\Resources\BorrowingRequests\Actions\RejectBorrowingRequestAction;
use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BorrowingRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('request_number')
                    ->label(__('fields.request_2'))
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                TextColumn::make('student_name_snapshot')
                    ->label(__('fields.student'))
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => collect([
                        $record->student_number_snapshot,
                        $record->student_class_snapshot,
                    ])->filter()->implode(' · ')),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('requested_at')
                    ->label(__('fields.scanned'))
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
                TextColumn::make('processor.name')
                    ->label(__('fields.processed_by'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('processed_at')
                    ->label(__('fields.processed_at'))
                    ->dateTime()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('requested_at', 'desc')
            ->poll('5s')
            ->filters([
                SelectFilter::make('status')
                    ->options(BorrowingRequestStatus::class)
                    ->default(BorrowingRequestStatus::Pending->value),
            ])
            ->recordActions([
                ViewAction::make(),
                ProcessBorrowingRequestAction::make(),
                CancelBorrowingRequestAction::make(),
                RejectBorrowingRequestAction::make(),
            ])
            ->toolbarActions([
                CreateBorrowingRequestFromCardAction::make(),
            ])
            ->recordUrl(fn ($record) => BorrowingRequestResource::getUrl('view', ['record' => $record]));
    }
}
