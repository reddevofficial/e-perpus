<?php

namespace App\Filament\Pages\Reports;

use App\Enums\LoanStatus;
use App\Models\Loan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BorrowingReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.reports.table';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    public static function getNavigationGroup(): ?string
    {
        return __('panel.groups.reports');
    }

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('panel.nav.borrowing_report');
    }

    protected static ?string $title = 'Laporan Peminjaman';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('fields.export_csv'))
                ->icon('heroicon-o-arrow-down-tray')
                ->url(route('reports.export', 'borrowing'))
                ->openUrlInNewTab(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Loan::query()->withCount('items'))
            ->defaultSort('borrowed_at', 'desc')
            ->columns([
                TextColumn::make('loan_number')
                    ->label(__('fields.loan_2'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('student_name_snapshot')
                    ->label(__('fields.student'))
                    ->searchable()
                    ->description(fn (Loan $record) => collect([
                        $record->student_number_snapshot,
                        $record->student_class_snapshot,
                    ])->filter()->implode(' · ')),
                TextColumn::make('items_count')->label(__('fields.copies')),
                TextColumn::make('borrowed_at')->label(__('fields.borrowed'))->date()->sortable(),
                TextColumn::make('due_date')->label(__('fields.due'))->date()->sortable(),
                TextColumn::make('returned_at')->label(__('fields.returned'))->dateTime()->placeholder('—'),
                TextColumn::make('status')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->options(LoanStatus::class),
                Filter::make('borrowed_between')
                    ->label(__('fields.borrowed_between'))
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        $query->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('borrowed_at', '>=', $date))
                            ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('borrowed_at', '<=', $date));
                    }),
            ]);
    }
}
