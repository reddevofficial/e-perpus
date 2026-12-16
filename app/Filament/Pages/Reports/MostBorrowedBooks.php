<?php

namespace App\Filament\Pages\Reports;

use App\Models\Book;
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

class MostBorrowedBooks extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.reports.table';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public static function getNavigationGroup(): ?string
    {
        return __('panel.groups.reports');
    }

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('panel.nav.most_borrowed');
    }

    protected static ?string $title = 'Buku Paling Dipinjam';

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
                ->url(route('reports.export', 'most-borrowed'))
                ->openUrlInNewTab(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Book::query()
                    ->withCount('loanItems as times_borrowed')
                    ->withCount('copies')
            )
            ->defaultSort('times_borrowed', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('isbn')
                    ->label(__('fields.isbn'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label(__('fields.category'))
                    ->badge()
                    ->toggleable(),
                TextColumn::make('times_borrowed')
                    ->label(__('fields.times_borrowed'))
                    ->badge()
                    ->color('success')
                    ->sortable(),
                TextColumn::make('copies_count')
                    ->label(__('fields.copies'))
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->relationship('category', 'name')
                    ->label(__('fields.category'))
                    ->searchable()
                    ->preload(),
                Filter::make('borrowed_between')
                    ->label(__('fields.borrowed_between'))
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        $query->when(
                            $data['from'] ?? null,
                            fn (Builder $q, $date) => $q->whereHas('loanItems.loan', fn ($loan) => $loan->whereDate('borrowed_at', '>=', $date))
                        )->when(
                            $data['until'] ?? null,
                            fn (Builder $q, $date) => $q->whereHas('loanItems.loan', fn ($loan) => $loan->whereDate('borrowed_at', '<=', $date))
                        );
                    }),
            ]);
    }
}
