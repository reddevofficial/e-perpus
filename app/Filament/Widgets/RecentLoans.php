<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Loans\LoanResource;
use App\Models\Loan;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentLoans extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 2;

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('panel.widgets.recent_loans'))
            ->query(Loan::query()->withCount('items')->latest('borrowed_at')->limit(8))
            ->columns([
                TextColumn::make('loan_number')
                    ->label(__('fields.loan_2'))
                    ->searchable(),
                TextColumn::make('student_name_snapshot')
                    ->label(__('fields.student'))
                    ->description(fn (Loan $record) => $record->student_class_snapshot),
                TextColumn::make('items_count')->label(__('fields.copies')),
                TextColumn::make('due_date')->label(__('fields.due'))->date(),
                TextColumn::make('status')->badge(),
            ])
            ->paginated(false)
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Loan $record) => LoanResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading(__('fields.hint_no_loans_yet'))
            ->emptyStateDescription(__('fields.hint_process_a_pending_request_to_create_the_first_loan'));
    }
}
