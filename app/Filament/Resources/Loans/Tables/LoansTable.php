<?php

namespace App\Filament\Resources\Loans\Tables;

use App\Enums\LoanStatus;
use App\Filament\Resources\Loans\Actions\ReturnLoanAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LoansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('loan_number')
                    ->label(__('fields.loan_2'))
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                TextColumn::make('student_name_snapshot')
                    ->label(__('fields.student'))
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => collect([
                        $record->student_number_snapshot,
                        $record->student_class_snapshot,
                    ])->filter()->implode(' · ')),
                TextColumn::make('kind')
                    ->label(__('fields.loan_kind'))
                    ->badge(),
                TextColumn::make('items_count')
                    ->counts(['items', 'openItems'])
                    ->label(__('fields.copies'))
                    ->description(fn ($record): ?string => $record->open_items_count > 0
                        ? __('fields.copies_still_out', ['count' => $record->open_items_count])
                        : null),
                TextColumn::make('borrowed_at')
                    ->label(__('fields.borrowed'))
                    ->date()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label(__('fields.due'))
                    ->date()
                    ->sortable()
                    ->color(fn ($record) => $record->isOverdue() ? 'danger' : null),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('overdue')
                    ->label(__('fields.overdue'))
                    ->state(fn ($record) => $record->isOverdue() ? $record->daysOverdue().' hari' : '—')
                    ->badge()
                    ->color(fn ($state) => $state === '—' ? 'gray' : 'danger'),
                TextColumn::make('staff.name')
                    ->label(__('fields.staff'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('borrowed_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(LoanStatus::class),
                Filter::make('overdue')
                    ->label(__('fields.overdue_only'))
                    ->query(fn (Builder $query) => $query->overdue()),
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
            ])
            ->recordActions([
                ViewAction::make(),
                ReturnLoanAction::make(),
            ]);
    }
}
