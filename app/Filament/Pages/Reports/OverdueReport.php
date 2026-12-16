<?php

namespace App\Filament\Pages\Reports;

use App\Models\LoanItem;
use App\Services\Reporting\OverdueSummaryService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Overdue report: every physical copy that is still out past its due date.
 *
 * Read-only by design. Staff record the return to clear a row; this screen
 * never changes loan status, so an overdue loan stays `active` until it is
 * actually returned.
 */
class OverdueReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.reports.table';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    public static function getNavigationGroup(): ?string
    {
        return __('panel.groups.reports');
    }

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('panel.nav.overdue_report');
    }

    protected static ?string $title = 'Rekap Keterlambatan Harian';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = app(OverdueSummaryService::class)->query()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('fields.export_csv'))
                ->icon('heroicon-o-arrow-down-tray')
                ->url(route('reports.export', 'overdue'))
                ->openUrlInNewTab(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(app(OverdueSummaryService::class)->query())
            ->heading('Buku yang belum dikembalikan setelah tanggal jatuh tempo')
            ->description(fn () => app(OverdueSummaryService::class)->headline())
            ->columns([
                TextColumn::make('loan.loan_number')
                    ->label(__('fields.loan_2'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('loan.student_name_snapshot')
                    ->label(__('fields.student'))
                    ->searchable()
                    ->sortable()
                    ->description(fn (LoanItem $record) => collect([
                        $record->loan?->student_number_snapshot,
                        $record->loan?->student_class_snapshot,
                    ])->filter()->implode(' · ')),
                TextColumn::make('bookCopy.inventory_number')
                    ->label(__('fields.inventory_number'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('bookCopy.book.title')
                    ->label(__('fields.title'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('loan.borrowed_at')
                    ->label(__('fields.borrowed'))
                    ->date()
                    ->toggleable(),
                TextColumn::make('loan.due_date')
                    ->label(__('fields.due'))
                    ->date()
                    ->sortable(),
                TextColumn::make('days_overdue')
                    ->label(__('fields.days_late'))
                    ->badge()
                    ->color('danger')
                    ->state(fn (LoanItem $record) => app(OverdueSummaryService::class)->daysOverdue($record->loan)),
            ])
            ->paginated([25, 50, 100])
            ->emptyStateHeading(__('fields.hint_nothing_is_overdue'))
            ->emptyStateDescription(__('fields.hint_every_loan_is_either_returned_or_still_within_its_due_d'));
    }

    /** Kept public for the widget tests and future filters. */
    public function overdueQuery(): Builder
    {
        return app(OverdueSummaryService::class)->query();
    }
}
