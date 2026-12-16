<?php

namespace App\Filament\Resources\Loans;

use App\Filament\Resources\Loans\Pages\ListLoans;
use App\Filament\Resources\Loans\Pages\ViewLoan;
use App\Filament\Resources\Loans\Tables\LoansTable;
use App\Models\Loan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LoanResource extends Resource
{
    protected static ?string $model = Loan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    public static function getNavigationGroup(): ?string
    {
        return __('panel.groups.circulation');
    }

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'loan_number';

    public static function getNavigationLabel(): string
    {
        return __('panel.nav.loans');
    }

    public static function getModelLabel(): string
    {
        return __('panel.labels.loan.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.labels.loan.plural');
    }

    public static function table(Table $table): Table
    {
        return LoansTable::configure($table);
    }

    public static function canCreate(): bool
    {
        // Loans are only created by processing a pending request.
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Loan::query()->overdue()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLoans::route('/'),
            'view' => ViewLoan::route('/{record}'),
        ];
    }
}
