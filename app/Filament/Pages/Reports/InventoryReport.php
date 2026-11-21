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

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Book Inventory';

    protected static ?string $title = 'Book inventory report';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export CSV')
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
                    ->label('Inventory')
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                TextColumn::make('book.title')
                    ->label('Title')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('book.isbn')
                    ->label('ISBN')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('condition')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('loan_items_count')
                    ->counts('loanItems')
                    ->label('Lent'),
            ])
            ->filters([
                SelectFilter::make('status')->options(BookCopyStatus::class),
                SelectFilter::make('condition')->options(BookCondition::class),
                SelectFilter::make('book')->relationship('book', 'title')->searchable()->preload(),
            ]);
    }
}
