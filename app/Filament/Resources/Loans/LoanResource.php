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
use Illuminate\Database\Eloquent\Model;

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

    protected static int $globalSearchResultsLimit = 8;

    /** @return array<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['loan_number', 'student_name_snapshot', 'student_number_snapshot'];
    }

    /** @return array<string, string> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return array_filter([
            __('fields.student') => $record->student_name_snapshot,
            __('fields.class') => $record->student_class_snapshot,
        ]);
    }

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
