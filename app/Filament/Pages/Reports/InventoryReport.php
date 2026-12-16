<?php

namespace App\Filament\Pages\Reports;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Models\BookCopy;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InventoryReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.reports.table';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    public static function getNavigationGroup(): ?string
    {
        return __('panel.groups.reports');
    }

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('panel.nav.inventory_report');
    }

    protected static ?string $title = 'Laporan Inventaris Buku';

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
                ->url(route('reports.export', 'inventory'))
                ->openUrlInNewTab(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(BookCopy::query()->with('book'))
            ->defaultSort('inventory_number')
            ->columns([
                TextColumn::make('inventory_number')
                    ->label(__('fields.inventory_number'))
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                TextColumn::make('book.title')
                    ->label(__('fields.title'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('book.isbn')
                    ->label(__('fields.isbn'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('condition')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('loan_items_count')
                    ->counts('loanItems')
                    ->label(__('fields.lent')),
            ])
            ->filters([
                SelectFilter::make('status')->options(BookCopyStatus::class),
                SelectFilter::make('condition')->options(BookCondition::class),
                SelectFilter::make('book')->relationship('book', 'title')->searchable()->preload(),
            ]);
    }
}
