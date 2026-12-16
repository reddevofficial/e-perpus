<?php

namespace App\Filament\Resources\Loans\Actions;

use App\Enums\BookCondition;
use App\Enums\LoanStatus;
use App\Exceptions\InvalidReturnException;
use App\Filament\Resources\Loans\LoanResource;
use App\Models\Loan;
use App\Services\Return\ReturnService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Partial return wizard: every open copy can be ticked individually and given
 * its own condition. Removed rows are simply not returned in this pass.
 */
class ReturnLoanAction
{
    public static function make(): Action
    {
        return Action::make('return')
            ->label(__('fields.record_return'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('primary')
            ->visible(fn (Loan $record) => $record->status === LoanStatus::Active
                && $record->openItems()->exists()
                && Auth::user()?->can('return', $record))
            ->modalHeading(fn (Loan $record) => 'Pengembalian eksemplar untuk '.$record->loan_number)
            ->modalDescription(__('fields.hint_remove_any_copy_that_is_not_being_returned_yet_partial'))
            ->modalSubmitActionLabel('Catat pengembalian')
            ->schema([
                Repeater::make('items')
                    ->label(__('fields.copies_being_returned'))
                    ->schema([
                        Hidden::make('loan_item_id'),
                        Hidden::make('title')->dehydrated(false),
                        TextInput::make('inventory_number')
                            ->label(__('fields.inventory_number'))
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('condition')
                            ->label(__('fields.condition_on_return'))
                            ->options(BookCondition::class)
                            ->default(BookCondition::Good->value)
                            ->required(),
                    ])
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                    ->columns(2)
                    ->default(fn (Loan $record) => $record->openItems()
                        ->with('bookCopy.book')
                        ->get()
                        ->mapWithKeys(fn ($item) => [
                            (string) Str::uuid() => [
                                'loan_item_id' => $item->getKey(),
                                'title' => $item->bookCopy?->book?->title,
                                'inventory_number' => $item->bookCopy?->inventory_number,
                                'condition' => BookCondition::Good->value,
                            ],
                        ])
                        ->all())
                    ->addable(false)
                    ->minItems(1)
                    ->required()
                    ->columnSpanFull(),
                DatePicker::make('returned_at')
                    ->label(__('fields.return_date'))
                    ->default(today())
                    ->maxDate(today())
                    ->required(),
                Textarea::make('notes')
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->action(function (array $data, Loan $record, Action $action) {
                try {
                    $return = app(ReturnService::class)->process(
                        loan: $record,
                        items: self::normaliseItems($data['items'] ?? []),
                        staff: Auth::user(),
                        returnedAt: $data['returned_at'],
                        notes: $data['notes'] ?? null,
                    );
                } catch (InvalidReturnException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Pengembalian tidak dapat dicatat')
                        ->body($e->getMessage())
                        ->send();

                    $action->halt();
                }

                $record->refresh();

                Notification::make()
                    ->success()
                    ->title($return->items()->count().' eksemplar dikembalikan')
                    ->body($record->status === LoanStatus::Completed
                        ? 'Semua eksemplar sudah kembali. Peminjaman selesai.'
                        : 'Peminjaman tetap berjalan untuk eksemplar yang belum kembali.')
                    ->send();
            })
            ->successRedirectUrl(fn (Loan $record) => LoanResource::getUrl('view', ['record' => $record]));
    }

    /**
     * Filament may hand the repeater state back with the enum instance in the
     * `condition` key; the service (and the audit log) always receive the plain
     * backing value.
     *
     * @param  array<int|string, array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function normaliseItems(array $items): array
    {
        return collect($items)
            ->map(function (array $item): array {
                $condition = $item['condition'] ?? null;

                if ($condition instanceof BookCondition) {
                    $item['condition'] = $condition->value;
                }

                return $item;
            })
            ->values()
            ->all();
    }
}
