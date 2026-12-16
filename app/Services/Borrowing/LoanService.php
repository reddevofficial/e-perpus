<?php

namespace App\Services\Borrowing;

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingRequestStatus;
use App\Enums\LoanKind;
use App\Enums\LoanStatus;
use App\Exceptions\BorrowingNotAllowedException;
use App\Exceptions\CopyUnavailableException;
use App\Models\BookCopy;
use App\Models\BorrowingRequest;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates a borrowing transaction from a pending request.
 *
 * Everything happens inside one database transaction with row level locks on
 * the request and the selected copies, so two staff members can never lend
 * the same physical copy. Inventory status is only changed after every rule
 * has passed; any failure rolls back the whole operation.
 */
class LoanService
{
    public function __construct(
        private readonly BorrowingEligibilityService $eligibility,
        private readonly TextbookService $textbooks,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array<int, int|string>  $copyIds  book_copies.id values
     *
     * @throws BorrowingNotAllowedException
     * @throws CopyUnavailableException
     */
    public function borrow(
        BorrowingRequest $request,
        array $copyIds,
        User $staff,
        CarbonInterface|string $borrowedAt,
        CarbonInterface|string $dueDate,
        ?string $notes = null,
        LoanKind $kind = LoanKind::General,
    ): Loan {
        $copyIds = array_values(array_unique(array_map('intval', $copyIds)));

        if ($copyIds === []) {
            throw BorrowingNotAllowedException::noCopiesSelected();
        }

        $borrowedAt = Carbon::parse($borrowedAt)->startOfDay();
        $dueDate = Carbon::parse($dueDate)->startOfDay();

        if ($dueDate->lt($borrowedAt)) {
            throw new BorrowingNotAllowedException('Tanggal jatuh tempo tidak boleh sebelum tanggal peminjaman.');
        }

        $loan = DB::transaction(function () use ($request, $copyIds, $staff, $borrowedAt, $dueDate, $notes, $kind) {
            /** @var BorrowingRequest $lockedRequest */
            $lockedRequest = BorrowingRequest::query()
                ->whereKey($request->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== BorrowingRequestStatus::Pending) {
                throw BorrowingNotAllowedException::requestNotPending();
            }

            // Re-check limits at processing time, never at scan time only.
            // Buku paket are compulsory and checked against the class instead.
            if ($kind === LoanKind::General) {
                $this->eligibility->assertStudentMayBorrow($lockedRequest->student_uuid, count($copyIds));
            }

            /** @var Collection<int, BookCopy> $copies */
            $copies = BookCopy::query()
                ->with('book')
                ->whereIn('id', $copyIds)
                ->lockForUpdate()
                ->get();

            if ($copies->count() !== count($copyIds)) {
                throw CopyUnavailableException::forInventoryNumbers(['unknown copy']);
            }

            $unavailable = $copies
                ->reject(fn (BookCopy $copy) => $copy->status === BookCopyStatus::Available)
                ->pluck('inventory_number')
                ->all();

            if ($unavailable !== []) {
                throw CopyUnavailableException::forInventoryNumbers($unavailable);
            }

            // Defence in depth: even when staff mistakenly flipped a copy back
            // to "available" while it is still out, the open loan item blocks a
            // second loan. Without this the unique open_copy_id index would
            // surface as an unhandled QueryException.
            $stillOnLoan = $copies
                ->filter(fn (BookCopy $copy) => $copy->openLoanItems()->exists())
                ->pluck('inventory_number')
                ->all();

            if ($stillOnLoan !== []) {
                throw CopyUnavailableException::forInventoryNumbers($stillOnLoan);
            }

            if ($kind === LoanKind::Textbook) {
                $this->textbooks->assertMayLend(
                    $lockedRequest->student_uuid,
                    $lockedRequest->student_class_snapshot,
                    $copies,
                );
            } elseif ($textbook = $copies->first(fn (BookCopy $copy): bool => (bool) $copy->book?->is_textbook)) {
                throw BorrowingNotAllowedException::textbookInGeneralLoan($textbook->book->title);
            }

            if (! $this->eligibility->allowMultipleCopiesSameBook()
                && $copies->pluck('book_id')->duplicates()->isNotEmpty()) {
                throw BorrowingNotAllowedException::multipleCopiesSameBook();
            }

            $loan = Loan::create([
                ...$lockedRequest->only([
                    'student_uuid',
                    'student_name_snapshot',
                    'student_number_snapshot',
                    'student_class_snapshot',
                ]),
                'kind' => $kind,
                'borrowing_request_id' => $lockedRequest->getKey(),
                'staff_id' => $staff->getKey(),
                'borrowed_at' => $borrowedAt,
                'due_date' => $dueDate,
                'returned_at' => null,
                'status' => LoanStatus::Active,
                'notes' => $notes,
            ]);

            foreach ($copies as $copy) {
                LoanItem::create([
                    'loan_id' => $loan->getKey(),
                    'book_copy_id' => $copy->getKey(),
                ]);

                $copy->forceFill(['status' => BookCopyStatus::Borrowed])->save();
            }

            $lockedRequest->markBorrowed($staff);

            $this->logger->log(
                action: 'loan.created',
                description: "Peminjaman {$loan->loan_number} dibuat untuk {$loan->student_name_snapshot} oleh {$staff->name}.",
                subject: $loan,
                properties: [
                    'request_number' => $lockedRequest->request_number,
                    'kind' => $kind->value,
                    'copies' => $copies->pluck('inventory_number')->all(),
                    'due_date' => $dueDate->toDateString(),
                ],
                user: $staff,
            );

            return $loan;
        }, attempts: 3);

        return $loan->refresh()->load('items.bookCopy.book');
    }
}
