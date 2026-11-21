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
            ->heading('Recent loans')
            ->query(Loan::query()->withCount('items')->latest('borrowed_at')->limit(8))
            ->columns([
                TextColumn::make('loan_number')
                    ->label('Loan #')
                    ->searchable(),
                TextColumn::make('student_name_snapshot')
                    ->label('Student')
                    ->description(fn (Loan $record) => $record->student_class_snapshot),
                TextColumn::make('items_count')->label('Copies'),
                TextColumn::make('due_date')->label('Due')->date(),
                TextColumn::make('status')->badge(),
            ])
            ->paginated(false)
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Loan $record) => LoanResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('No loans yet')
            ->emptyStateDescription('Process a pending request to create the first loan.');
    }
}
