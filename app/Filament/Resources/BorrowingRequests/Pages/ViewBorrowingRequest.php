<?php

namespace App\Filament\Resources\BorrowingRequests\Pages;

use App\Filament\Resources\BorrowingRequests\Actions\CancelBorrowingRequestAction;
use App\Filament\Resources\BorrowingRequests\Actions\ProcessBorrowingRequestAction;
use App\Filament\Resources\BorrowingRequests\Actions\RejectBorrowingRequestAction;
use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use App\Filament\Resources\Loans\LoanResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewBorrowingRequest extends ViewRecord
{
    protected static string $resource = BorrowingRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ProcessBorrowingRequestAction::make(),
            CancelBorrowingRequestAction::make(),
            RejectBorrowingRequestAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('fields.request'))
                    ->columns(3)
                    ->schema([
                        TextEntry::make('request_number')->label(__('fields.request_number'))->copyable(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('requested_at')->label(__('fields.scanned_at'))->dateTime(),
                        TextEntry::make('scannerDevice.name')->label(__('fields.scanner_device_legacy'))->placeholder(__('fields.card_scan')),
                        TextEntry::make('processor.name')->label(__('fields.processed_by'))->placeholder('—'),
                        TextEntry::make('processed_at')->label(__('fields.processed_at'))->dateTime()->placeholder('—'),
                        TextEntry::make('rejection_reason')
                            ->label(__('fields.reason_notes'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
                Section::make(__('fields.student_identity_snapshot'))
                    ->description(__('fields.hint_captured_from_the_attendance_database_when_the_card_was'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('student_name_snapshot')->label(__('fields.name')),
                        TextEntry::make('student_number_snapshot')->label(__('fields.student_number'))->placeholder('—'),
                        TextEntry::make('student_class_snapshot')->label(__('fields.class'))->placeholder('—'),
                        TextEntry::make('student_uuid')->label(__('fields.uuid'))->copyable()->fontFamily('mono'),
                    ]),
                Section::make(__('fields.resulting_loan'))
                    ->visible(fn ($record) => $record->loan !== null)
                    ->schema([
                        TextEntry::make('loan.loan_number')
                            ->label(__('fields.loan_number'))
                            ->url(fn ($record) => $record->loan
                                ? LoanResource::getUrl('view', ['record' => $record->loan])
                                : null),
                        TextEntry::make('loan.due_date')->label(__('fields.due_date'))->date(),
                    ]),
            ]);
    }
}
