<?php

namespace App\Filament\Resources\BorrowingRequests\Actions;

use App\Exceptions\BorrowingNotAllowedException;
use App\Exceptions\CopyUnavailableException;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingRequest;
use App\Models\Loan;
use App\Services\Borrowing\BorrowingEligibilityService;
use App\Services\Borrowing\LoanService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;

/**
 * Staff-side borrowing wizard.
 *
 * The student comes from the pending request snapshot; the staff member only
 * chooses physical copies and dates. Inventory and limits are re-validated by
 * LoanService inside a transaction.
 */
class ProcessBorrowingRequestAction
{
    public static function make(): Action
    {
        return Action::make('process')
            ->label(__('fields.process_borrowing'))
            ->icon('heroicon-o-arrow-right-circle')
            ->color('success')
            ->visible(fn (BorrowingRequest $record) => $record->isPending()
                && Auth::user()?->can('process', $record))
            ->modalHeading(fn (BorrowingRequest $record) => 'Lend books to '.$record->student_name_snapshot)
            ->modalDescription('Pilih judul, lalu centang satu atau beberapa nomor induk buku yang tersedia.')
            ->modalSubmitActionLabel('Create loan')
            ->schema([
                Select::make('book_id')
                    ->label('Buku (cari ISBN, judul, atau nomor induk buku)')
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('copy_ids', []))
                    ->getSearchResultsUsing(fn (string $search) => Book::query()
                        ->search($search)
                        ->orderBy('title')
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Book $book) => [
                            $book->getKey() => trim(($book->isbn ? "[{$book->isbn}] " : '').$book->title),
                        ]))
                    ->getOptionLabelUsing(fn ($value) => ($book = Book::find($value))
                        ? trim(($book->isbn ? "[{$book->isbn}] " : '').$book->title)
                        : null)
                    ->columnSpanFull(),
                Select::make('copy_ids')
                    ->label('Nomor induk buku yang tersedia')
                    ->multiple()
                    ->required()
                    ->options(function (Get $get) {
                        if (blank($get('book_id'))) {
                            return [];
                        }

                        return BookCopy::query()
                            ->available()
                            ->where('book_id', $get('book_id'))
                            ->orderBy('inventory_number')
                            ->pluck('inventory_number', 'id')
                            ->all();
                    })
                    ->helperText(function (Get $get) {
                        if (blank($get('book_id'))) {
                            return 'Choose a book first to see its available copies.';
                        }

                        $count = BookCopy::query()->available()->where('book_id', $get('book_id'))->count();

                        return $count === 0
                            ? 'No available copies for this title.'
                            : "{$count} available copy(ies) for this title.";
                    })
                    ->columnSpanFull(),
                DatePicker::make('borrowed_at')
                    ->label(__('fields.borrowing_date'))
                    ->required()
                    ->default(today())
                    ->maxDate(today()),
                DatePicker::make('due_date')
                    ->label(__('fields.due_date'))
                    ->required()
                    ->default(fn () => today()->addDays(
                        app(BorrowingEligibilityService::class)->loanDurationDays()
                    )),
                Textarea::make('notes')
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->action(function (array $data, BorrowingRequest $record, Action $action) {
                try {
                    $loan = app(LoanService::class)->borrow(
                        request: $record,
                        copyIds: $data['copy_ids'] ?? [],
                        staff: Auth::user(),
                        borrowedAt: $data['borrowed_at'],
                        dueDate: $data['due_date'],
                        notes: $data['notes'] ?? null,
                    );
                } catch (BorrowingNotAllowedException|CopyUnavailableException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Borrowing could not be processed')
                        ->body($e->getMessage())
                        ->send();

                    $action->halt();
                }

                /** @var Loan $loan */
                Notification::make()
                    ->success()
                    ->title('Loan created: '.$loan->loan_number)
                    ->body('Due on '.$loan->due_date->format('d M Y').'.')
                    ->send();

                $record->refresh();
            });
    }
}
