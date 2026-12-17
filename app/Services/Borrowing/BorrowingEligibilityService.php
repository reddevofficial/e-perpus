<?php

namespace App\Services\Borrowing;

use App\Enums\LoanStatus;
use App\Exceptions\BorrowingNotAllowedException;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Services\Settings\SettingsService;

/**
 * Central borrowing rules, shared by QR scan intake and staff processing.
 *
 * Rules live here so the scanner and the admin panel can never disagree
 * about limits or overdue blocking.
 */
class BorrowingEligibilityService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly TextbookService $textbooks,
    ) {}

    /** Copies currently out on active general loans. Buku paket have their own limit. */
    public function activeCopiesCount(string $studentUuid): int
    {
        return LoanItem::query()
            ->whereNull('returned_at')
            ->whereHas('loan', function ($query) use ($studentUuid) {
                $query->where('student_uuid', $studentUuid)
                    ->general()
                    ->where('status', LoanStatus::Active);
            })
            ->count();
    }

    public function hasOverdueCopies(string $studentUuid): bool
    {
        return Loan::query()
            ->general()
            ->overdue()
            ->where('student_uuid', $studentUuid)
            ->exists();
    }

    public function maxCopies(): int
    {
        return max(1, $this->settings->getInt('borrowing.max_books_per_student', 3));
    }

    public function loanDurationDays(): int
    {
        return max(1, $this->settings->getInt('borrowing.loan_duration_days', 7));
    }

    public function allowMultipleCopiesSameBook(): bool
    {
        return $this->settings->getBool('borrowing.allow_multiple_copies_same_book', false);
    }

    /**
     * @throws BorrowingNotAllowedException
     */
    public function assertStudentMayBorrow(string $studentUuid, int $additionalCopies = 0): void
    {
        if ($this->settings->getBool('borrowing.block_when_overdue', false) && $this->hasOverdueCopies($studentUuid)) {
            throw BorrowingNotAllowedException::overdueBooks();
        }

        if ($this->activeCopiesCount($studentUuid) + $additionalCopies > $this->maxCopies()) {
            throw BorrowingNotAllowedException::limitReached($this->maxCopies());
        }
    }

    /**
     * A card scan opens a request for either kind of loan. A student whose
     * general loans are used up can still collect buku paket.
     *
     * @throws BorrowingNotAllowedException
     */
    public function assertStudentMayRequest(string $studentUuid, ?string $className): void
    {
        try {
            $this->assertStudentMayBorrow($studentUuid, 1);
        } catch (BorrowingNotAllowedException $e) {
            if (! $this->textbooks->hasLendable($studentUuid, $className)) {
                throw $e;
            }
        }
    }
}
