<?php

namespace App\Filament\Resources\BorrowingRequests\Pages;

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
            RejectBorrowingRequestAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Request')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('request_number')->label('Request number')->copyable(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('requested_at')->label('Scanned at')->dateTime(),
                        TextEntry::make('scannerDevice.name')->label('Scanner')->placeholder('—'),
                        TextEntry::make('processor.name')->label('Processed by')->placeholder('—'),
                        TextEntry::make('processed_at')->label('Processed at')->dateTime()->placeholder('—'),
                        TextEntry::make('rejection_reason')
                            ->label('Reason / notes')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
                Section::make('Student identity snapshot')
                    ->description('Captured from the attendance database when the card was scanned.')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('student_name_snapshot')->label('Name'),
                        TextEntry::make('student_number_snapshot')->label('Student number')->placeholder('—'),
                        TextEntry::make('student_class_snapshot')->label('Class')->placeholder('—'),
                        TextEntry::make('student_uuid')->label('UUID')->copyable()->fontFamily('mono'),
                    ]),
                Section::make('Resulting loan')
                    ->visible(fn ($record) => $record->loan !== null)
                    ->schema([
                        TextEntry::make('loan.loan_number')
                            ->label('Loan number')
                            ->url(fn ($record) => $record->loan
                                ? LoanResource::getUrl('view', ['record' => $record->loan])
                                : null),
                        TextEntry::make('loan.due_date')->label('Due date')->date(),
                    ]),
            ]);
    }
}
