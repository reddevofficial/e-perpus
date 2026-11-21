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
                Section::make('Loan')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('loan_number')->label('Loan number')->copyable(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('borrowed_at')->label('Borrowed at')->dateTime(),
                        TextEntry::make('due_date')->label('Due date')->date(),
                        TextEntry::make('returned_at')->label('Completed at')->dateTime()->placeholder('—'),
                        TextEntry::make('overdue')
                            ->label('Overdue')
                            ->state(fn ($record) => $record->isOverdue() ? $record->daysOverdue().' day(s)' : 'No')
                            ->badge()
                            ->color(fn ($state) => $state === 'No' ? 'success' : 'danger'),
                        TextEntry::make('staff.name')->label('Processed by'),
                        TextEntry::make('borrowingRequest.request_number')
                            ->label('Source request')
                            ->placeholder('—'),
                        TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                    ]),
                Section::make('Student identity snapshot')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('student_name_snapshot')->label('Name'),
                        TextEntry::make('student_number_snapshot')->label('Student number')->placeholder('—'),
                        TextEntry::make('student_class_snapshot')->label('Class')->placeholder('—'),
                        TextEntry::make('student_uuid')->label('UUID')->copyable()->fontFamily('mono'),
                    ]),
                Section::make('Physical copies')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('bookCopy.inventory_number')->label('Inventory'),
                                TextEntry::make('bookCopy.book.title')->label('Title')->columnSpan(2),
                                TextEntry::make('returned_at')->label('Returned')->dateTime()->placeholder('Still out'),
                                TextEntry::make('return_condition')->label('Condition')->badge()->placeholder('—'),
                            ])
                            ->columns(5),
                    ]),
            ]);
    }
}
