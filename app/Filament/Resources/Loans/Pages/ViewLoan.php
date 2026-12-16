<?php

namespace App\Filament\Resources\Loans\Pages;

use App\Filament\Resources\Loans\Actions\ReturnLoanAction;
use App\Filament\Resources\Loans\LoanResource;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewLoan extends ViewRecord
{
    protected static string $resource = LoanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ReturnLoanAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('fields.loan'))
                    ->columns(3)
                    ->schema([
                        TextEntry::make('loan_number')->label(__('fields.loan_number'))->copyable(),
                        TextEntry::make('kind')->label(__('fields.loan_kind'))->badge(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('borrowed_at')->label(__('fields.borrowed_at'))->dateTime(),
                        TextEntry::make('due_date')->label(__('fields.due_date'))->date(),
                        TextEntry::make('returned_at')->label(__('fields.completed_at'))->dateTime()->placeholder('—'),
                        TextEntry::make('overdue')
                            ->label(__('fields.overdue'))
                            ->state(fn ($record) => $record->isOverdue() ? $record->daysOverdue().' day(s)' : 'No')
                            ->badge()
                            ->color(fn ($state) => $state === 'No' ? 'success' : 'danger'),
                        TextEntry::make('staff.name')->label(__('fields.processed_by')),
                        TextEntry::make('borrowingRequest.request_number')
                            ->label(__('fields.source_request'))
                            ->placeholder('—'),
                        TextEntry::make('notes')->label(__('fields.notes'))->placeholder('—')->columnSpanFull(),
                    ]),
                Section::make(__('fields.student_identity_snapshot'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('student_name_snapshot')->label(__('fields.name')),
                        TextEntry::make('student_number_snapshot')->label(__('fields.student_number'))->placeholder('—'),
                        TextEntry::make('student_class_snapshot')->label(__('fields.class'))->placeholder('—'),
                        TextEntry::make('student_uuid')->label(__('fields.uuid'))->copyable()->fontFamily('mono'),
                    ]),
                Section::make(__('fields.physical_copies'))
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('bookCopy.inventory_number')->label(__('fields.inventory_number')),
                                TextEntry::make('bookCopy.book.title')->label(__('fields.title'))->columnSpan(2),
                                TextEntry::make('returned_at')->label(__('fields.returned'))->dateTime()->placeholder(__('fields.still_out')),
                                TextEntry::make('return_condition')->label(__('fields.condition'))->badge()->placeholder('—'),
                            ])
                            ->columns(5),
                    ]),
            ]);
    }
}
