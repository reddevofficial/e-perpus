<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Reports\OverdueReport;
use App\Models\LoanItem;
use App\Services\Reporting\OverdueSummaryService;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Compact dashboard view of the overdue summary.
 *
 * Shares the exact query and day calculation with the report screen and the
 * `library:overdue-summary` command, so the three can never disagree.
 */
class OverdueBooks extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 2;

    protected ?string $pollingInterval = '60s';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('panel.widgets.overdue_books'))
            ->description(fn () => app(OverdueSummaryService::class)->headline())
            ->query(app(OverdueSummaryService::class)->query())
            ->columns([
                TextColumn::make('loan.student_name_snapshot')
                    ->label(__('fields.student'))
                    ->description(fn (LoanItem $record) => $record->loan?->student_class_snapshot),
                TextColumn::make('bookCopy.inventory_number')
                    ->label(__('fields.inventory_number'))
                    ->copyable(),
                TextColumn::make('bookCopy.book.title')
                    ->label(__('fields.title'))
                    ->limit(40)
                    ->wrap(),
                TextColumn::make('loan.due_date')
                    ->label(__('fields.due'))
                    ->date(),
                TextColumn::make('days_overdue')
                    ->label(__('fields.late'))
                    ->badge()
                    ->color('danger')
                    ->state(fn (LoanItem $record) => app(OverdueSummaryService::class)->daysOverdue($record->loan).'d'),
            ])
            ->paginated(false)
            ->recordActions([
                ViewAction::make()
                    ->url(fn (LoanItem $record) => OverdueReport::getUrl()),
            ])
            ->emptyStateHeading(__('fields.hint_nothing_is_overdue'))
            ->emptyStateDescription(__('fields.hint_every_loan_is_either_returned_or_still_within_its_due_d'));
    }
}
