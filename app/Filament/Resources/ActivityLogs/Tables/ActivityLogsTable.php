<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\ActivityLog;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('fields.when'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('fields.staff'))
                    ->placeholder(__('fields.system'))
                    ->searchable(),
                TextColumn::make('action')
                    ->label(__('fields.action'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => static::actionLabel($state))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('subject_type')
                    ->label(__('fields.record'))
                    ->formatStateUsing(fn ($state, $record) => $state
                        ? class_basename($state).' #'.$record->subject_id
                        : '—')
                    ->toggleable(),
                TextColumn::make('ip_address')
                    ->label(__('fields.ip'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('action')
                    ->options(fn () => ActivityLog::query()
                        ->distinct()
                        ->orderBy('action')
                        ->pluck('action', 'action')
                        ->map(fn (string $action): string => static::actionLabel($action))
                        ->all())
                    ->searchable(),
                SelectFilter::make('user_id')
                    ->relationship('user', 'name')
                    ->label(__('fields.staff')),
                Filter::make('created_between')
                    ->label(__('fields.date_range'))
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        $query->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([]);
    }

    /**
     * The audit trail stores machine keys so the log stays queryable; the table
     * shows the Indonesian label for each known action.
     */
    public static function actionLabel(string $action): string
    {
        $key = 'panel.activity.'.$action;

        return Lang::has($key) ? __($key) : $action;
    }
}
