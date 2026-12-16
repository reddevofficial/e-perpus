<?php

namespace App\Filament\Resources\BorrowingRequests\Actions;

use App\Enums\LoanKind;
use App\Exceptions\BorrowingNotAllowedException;
use App\Exceptions\CopyUnavailableException;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingRequest;
use App\Models\Loan;
use App\Services\Borrowing\BorrowingEligibilityService;
use App\Services\Borrowing\LoanService;
use App\Services\Borrowing\TextbookService;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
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
            ->modalHeading(fn (BorrowingRequest $record) => 'Pinjamkan buku kepada '.$record->student_name_snapshot)
            ->modalDescription('Buku paket dicatat terpisah dan tidak mengurangi batas pinjaman umum siswa.')
            ->modalSubmitActionLabel('Buat peminjaman')
            ->schema([
                ToggleButtons::make('kind')
                    ->label(__('fields.loan_kind'))
                    ->options(LoanKind::class)
                    ->default(LoanKind::General)
                    ->inline()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set, LoanKind|string|null $state) => $set(
                        'due_date',
                        self::dueDateFor(self::kind($state))->toDateString(),
                    ))
                    ->columnSpanFull(),
                Select::make('textbook_copy_ids')
                    ->label('Eksemplar buku paket (pindai nomor induk buku atau cari judul)')
                    ->visible(fn (Get $get): bool => self::kind($get('kind')) === LoanKind::Textbook)
                    ->multiple()
                    ->required()
                    ->options(fn (BorrowingRequest $record): array => self::textbookCopies($record))
                    ->getSearchResultsUsing(fn (string $search, BorrowingRequest $record): array => self::textbookCopies($record, $search))
                    ->getOptionLabelsUsing(fn (array $values): array => BookCopy::query()
                        ->with('book')
                        ->findMany($values)
                        ->mapWithKeys(fn (BookCopy $copy): array => [$copy->getKey() => $copy->label()])
                        ->all())
                    ->helperText(fn (BorrowingRequest $record): string => self::textbookHint($record))
                    ->columnSpanFull(),
                Select::make('book_id')
                    ->visible(fn (Get $get): bool => self::kind($get('kind')) === LoanKind::General)
                    ->label('Buku (cari ISBN, judul, atau nomor induk buku)')
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('copy_ids', []))
                    ->getSearchResultsUsing(fn (string $search) => Book::query()
                        ->general()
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
                    ->visible(fn (Get $get): bool => self::kind($get('kind')) === LoanKind::General)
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
                            return 'Pilih buku terlebih dahulu untuk melihat eksemplar yang tersedia.';
                        }

                        $count = BookCopy::query()->available()->where('book_id', $get('book_id'))->count();

                        return $count === 0
                            ? 'Tidak ada eksemplar tersedia untuk judul ini.'
                            : "{$count} eksemplar tersedia untuk judul ini.";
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
                    ->default(fn () => self::dueDateFor(LoanKind::General)),
                Textarea::make('notes')
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->action(function (array $data, BorrowingRequest $record, Action $action) {
                $kind = self::kind($data['kind'] ?? null);

                try {
                    $loan = app(LoanService::class)->borrow(
                        request: $record,
                        copyIds: $data[$kind === LoanKind::Textbook ? 'textbook_copy_ids' : 'copy_ids'] ?? [],
                        staff: Auth::user(),
                        borrowedAt: $data['borrowed_at'],
                        dueDate: $data['due_date'],
                        notes: $data['notes'] ?? null,
                        kind: $kind,
                    );
                } catch (BorrowingNotAllowedException|CopyUnavailableException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Peminjaman tidak dapat diproses')
                        ->body($e->getMessage())
                        ->send();

                    $action->halt();
                }

                /** @var Loan $loan */
                Notification::make()
                    ->success()
                    ->title('Peminjaman dibuat: '.$loan->loan_number)
                    ->body('Jatuh tempo '.$loan->due_date->format('d M Y').'.')
                    ->send();

                $record->refresh();
            });
    }

    /** The form hands the choice back as the enum or as its plain value. */
    private static function kind(LoanKind|string|null $state): LoanKind
    {
        return $state instanceof LoanKind ? $state : (LoanKind::tryFrom((string) $state) ?? LoanKind::General);
    }

    private static function dueDateFor(LoanKind $kind): CarbonInterface
    {
        return $kind === LoanKind::Textbook
            ? app(TextbookService::class)->defaultDueDate()
            : today()->addDays(app(BorrowingEligibilityService::class)->loanDurationDays());
    }

    /**
     * Copies on the shelf of the textbooks this student does not hold yet.
     *
     * @return array<int, string>
     */
    private static function textbookCopies(BorrowingRequest $request, string $search = ''): array
    {
        $books = app(TextbookService::class)->notHeld($request->student_uuid, $request->student_class_snapshot);

        return BookCopy::query()
            ->available()
            ->whereIn('book_id', $books->modelKeys())
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('inventory_number', 'like', "%{$search}%")
                ->orWhereHas('book', fn (Builder $book) => $book->where('title', 'like', "%{$search}%"))))
            ->with('book')
            ->orderBy('book_id')
            ->orderBy('inventory_number')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (BookCopy $copy): array => [$copy->getKey() => $copy->label()])
            ->all();
    }

    private static function textbookHint(BorrowingRequest $request): string
    {
        $textbooks = app(TextbookService::class);
        $required = $textbooks->forClass($request->student_class_snapshot);

        if ($required->isEmpty()) {
            return 'Belum ada buku paket untuk kelas siswa ini. Tandai bukunya di menu Buku.';
        }

        $notHeld = $textbooks->notHeld($request->student_uuid, $request->student_class_snapshot);

        return $notHeld->isEmpty()
            ? "Siswa sudah memegang semua {$required->count()} buku paketnya."
            : 'Belum dipegang '.$notHeld->count().' dari '.$required->count().': '.$notHeld->pluck('title')->implode(', ').'.';
    }
}
