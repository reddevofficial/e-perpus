<?php

namespace App\Filament\Pages\Reports;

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

class StudentHistory extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.reports.table';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    public static function getNavigationGroup(): ?string
    {
        return __('panel.groups.reports');
    }

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('panel.nav.student_history');
    }

    protected static ?string $title = 'Riwayat Peminjaman Siswa';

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
                ->url(route('reports.export', 'student-history'))
                ->openUrlInNewTab(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Loan::query()->withCount('items'))
            ->defaultSort('borrowed_at', 'desc')
            ->searchPlaceholder('Cari nama siswa, nomor induk, kelas, atau nomor peminjaman')
            ->columns([
                TextColumn::make('student_name_snapshot')
                    ->label(__('fields.student'))
                    ->searchable()
                    ->description(fn (Loan $record) => collect([
                        $record->student_number_snapshot,
                        $record->student_class_snapshot,
                    ])->filter()->implode(' · ')),
                TextColumn::make('student_number_snapshot')
                    ->label(__('fields.student_number'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('loan_number')
                    ->label(__('fields.loan_2'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('borrowed_at')->label(__('fields.borrowed'))->date()->sortable(),
                TextColumn::make('due_date')->label(__('fields.due'))->date(),
                TextColumn::make('returned_at')->label(__('fields.returned'))->dateTime()->placeholder('—'),
                TextColumn::make('status')->badge(),
                TextColumn::make('items_count')->label(__('fields.copies')),
            ])
            ->filters([
                SelectFilter::make('student_class_snapshot')
                    ->label(__('fields.class'))
                    ->options(fn () => Loan::query()
                        ->whereNotNull('student_class_snapshot')
                        ->distinct()
                        ->orderBy('student_class_snapshot')
                        ->pluck('student_class_snapshot', 'student_class_snapshot')
                        ->all())
                    ->searchable(),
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
