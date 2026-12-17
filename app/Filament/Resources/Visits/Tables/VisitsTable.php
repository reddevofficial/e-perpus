<?php

namespace App\Filament\Resources\Visits\Tables;

use App\Enums\VisitPurpose;
use App\Filament\Actions\StudentCardAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class VisitsTable
{
    private const TODAY = 'today';

    private const MONTH = 'month';

    private const RANGE = 'range';

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['borrowingRequest', 'recorder']))
            ->columns([
                TextColumn::make('student_name_snapshot')
                    ->label(__('fields.student'))
                    ->searchable(['student_name_snapshot', 'student_number_snapshot', 'student_class_snapshot'])
                    ->sortable()
                    ->description(fn ($record) => collect([
                        $record->student_number_snapshot,
                        $record->student_class_snapshot,
                    ])->filter()->implode(' · ')),
                TextColumn::make('visit_date')
                    ->label(__('fields.visit_date'))
                    ->date('j M Y')
                    ->sortable(),
                TextColumn::make('visited_at')
                    ->label(__('fields.arrival_time'))
                    ->time('H:i')
                    ->sortable(),
                TextColumn::make('purpose')
                    ->label(__('fields.visit_purpose'))
                    ->badge(),
                TextColumn::make('recorder.name')
                    ->label(__('fields.staff'))
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->defaultSort('visited_at', 'desc')
            ->filters([
                self::periodFilter(),
                SelectFilter::make('purpose')
                    ->label(__('fields.visit_purpose'))
                    ->options(VisitPurpose::class)
                    ->query(function (Builder $query, array $data): void {
                        $purpose = VisitPurpose::tryFrom((string) ($data['value'] ?? ''));

                        $query->when($purpose, fn (Builder $query) => $query->forPurpose($purpose));
                    }),
            ])
            ->toolbarActions([
                StudentCardAction::make(__('fields.new_visit_from_card'), 'visits.create'),
            ]);
    }

    private static function periodFilter(): Filter
    {
        return Filter::make('period')
            ->schema([
                Select::make('period')
                    ->label(__('fields.period'))
                    ->options(self::periods())
                    ->placeholder(__('fields.period_all'))
                    ->default(self::TODAY)
                    ->live(),
                DatePicker::make('from')
                    ->label(__('fields.date_from'))
                    ->visible(fn (Get $get): bool => $get('period') === self::RANGE),
                DatePicker::make('until')
                    ->label(__('fields.date_until'))
                    ->visible(fn (Get $get): bool => $get('period') === self::RANGE),
            ])
            ->query(function (Builder $query, array $data): void {
                [$from, $until] = self::range($data);

                $query
                    ->when($from, fn (Builder $query) => $query->where('visit_date', '>=', $from))
                    ->when($until, fn (Builder $query) => $query->where('visit_date', '<=', $until));
            })
            ->indicateUsing(fn (array $data): ?string => self::indicator($data));
    }

    /** @return array<string, string> */
    private static function periods(): array
    {
        return [
            self::TODAY => __('fields.period_today'),
            self::MONTH => __('fields.period_month'),
            self::RANGE => __('fields.date_range'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: ?string, 1: ?string}
     */
    private static function range(array $data): array
    {
        return match ($data['period'] ?? null) {
            self::TODAY => [today()->toDateString(), today()->toDateString()],
            self::MONTH => [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()],
            self::RANGE => [
                filled($data['from'] ?? null) ? Carbon::parse($data['from'])->toDateString() : null,
                filled($data['until'] ?? null) ? Carbon::parse($data['until'])->toDateString() : null,
            ],
            default => [null, null],
        };
    }

    /** @param  array<string, mixed>  $data */
    private static function indicator(array $data): ?string
    {
        $period = $data['period'] ?? null;

        if ($period !== self::RANGE) {
            return self::periods()[$period] ?? null;
        }

        [$from, $until] = array_map(
            fn (?string $date): string => $date ? Carbon::parse($date)->translatedFormat('j M Y') : '…',
            self::range($data),
        );

        return "{$from} – {$until}";
    }
}
