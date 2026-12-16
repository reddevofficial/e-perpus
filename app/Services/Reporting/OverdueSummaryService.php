<?php

namespace App\Services\Reporting;

use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\LoanItem;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Daily overdue summary.
 *
 * "Overdue" has exactly one definition in this application: the loan is still
 * `active`, its due date is before today (application timezone) and at least
 * one physical copy has not been returned. Due dates are dates, so a loan that
 * is due today is not late; it becomes late at 00:00 local time the next day.
 *
 * The service never changes a loan status. Expiry is a derived fact, not a
 * stored state, so nothing can silently drift out of sync.
 */
class OverdueSummaryService
{
    /** Rows of overdue copies (one row per physical copy still out). */
    public function query(?CarbonInterface $asOf = null): Builder
    {
        $asOf = $this->dateInAppTimezone($asOf);

        return LoanItem::query()
            ->with(['loan', 'bookCopy.book'])
            ->whereNull('loan_items.returned_at')
            ->whereHas('loan', function (Builder $query) use ($asOf) {
                $query->where('loans.status', LoanStatus::Active->value)
                    ->whereDate('loans.due_date', '<', $asOf->toDateString());
            })
            ->orderBy(
                Loan::query()
                    ->select('due_date')
                    ->whereColumn('loans.id', 'loan_items.loan_id')
            );
    }

    /**
     * Overdue copies that belong to one student.
     */
    public function queryForStudent(string $studentUuid, ?CarbonInterface $asOf = null): Builder
    {
        return $this->query($asOf)
            ->whereHas('loan', fn (Builder $query) => $query->where('loans.student_uuid', $studentUuid));
    }

    /**
     * Totals plus one row per overdue copy, ready for the report screen,
     * the dashboard widget and the daily snapshot file.
     *
     * @return array{
     *     generated_at: string,
     *     as_of: string,
     *     timezone: string,
     *     total_loans: int,
     *     total_copies: int,
     *     total_students: int,
     *     rows: array<int, array<string, mixed>>
     * }
     */
    public function summary(?CarbonInterface $asOf = null): array
    {
        $asOf = $this->dateInAppTimezone($asOf);

        /** @var Collection<int, LoanItem> $items */
        $items = $this->query($asOf)->get();

        $rows = $items->map(function (LoanItem $item) use ($asOf) {
            /** @var Loan $loan */
            $loan = $item->loan;

            return [
                'loan_id' => $loan->getKey(),
                'loan_number' => $loan->loan_number,
                'student_uuid' => $loan->student_uuid,
                'student_name' => $loan->student_name_snapshot,
                'student_number' => $loan->student_number_snapshot,
                'student_class' => $loan->student_class_snapshot,
                'book_copy_id' => $item->book_copy_id,
                'inventory_number' => $item->bookCopy?->inventory_number,
                'book_title' => $item->bookCopy?->book?->title,
                'isbn' => $item->bookCopy?->book?->isbn,
                'borrowed_at' => $loan->borrowed_at?->toDateString(),
                'due_date' => $loan->due_date?->toDateString(),
                'days_overdue' => $this->daysOverdue($loan, $asOf),
            ];
        })->all();

        return [
            'generated_at' => now()->toIso8601String(),
            'as_of' => $asOf->toDateString(),
            'timezone' => $this->timezone(),
            'total_loans' => $items->pluck('loan_id')->unique()->count(),
            'total_copies' => count($rows),
            'total_students' => $items->pluck('loan.student_uuid')->unique()->count(),
            'rows' => $rows,
        ];
    }

    /** Compact text used by the report screen and the dashboard widget. */
    public function headline(?CarbonInterface $asOf = null): string
    {
        $summary = $this->summary($asOf);

        if ($summary['total_copies'] === 0) {
            return 'Tidak ada buku terlambat per '.$summary['as_of'].'.';
        }

        return sprintf(
            '%d late loan(s) · %d copy(ies) not returned · %d student(s) · as of %s',
            $summary['total_loans'],
            $summary['total_copies'],
            $summary['total_students'],
            $summary['as_of'],
        );
    }

    /**
     * Whole days between the due date and "today" in the application timezone.
     * Only meaningful for loans that are already past due.
     */
    public function daysOverdue(Loan $loan, ?CarbonInterface $asOf = null): int
    {
        $due = $this->dateInAppTimezone($loan->due_date);

        return max(0, (int) $due->diffInDays($this->dateInAppTimezone($asOf)));
    }

    public function timezone(): string
    {
        return (string) config('app.timezone', 'UTC');
    }

    private function dateInAppTimezone(?CarbonInterface $date = null): Carbon
    {
        return Carbon::parse($date ?? now(), $this->timezone())->startOfDay();
    }
}
