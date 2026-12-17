<?php

use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Services\Borrowing\BorrowingEligibilityService;
use App\Support\Student\InteractsWithStudentArea;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * “Buku saya” — active general loans of the signed-in student only.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;

    public function with(): array
    {
        $loans = Loan::query()
            ->where('student_uuid', $this->studentUuid())
            ->general()
            ->where('status', LoanStatus::Active)
            ->with(['items.bookCopy', 'items.book.author'])
            ->orderBy('due_date')
            ->get();

        return [
            'loans' => $loans,
            'onLoan' => $loans->sum(fn (Loan $loan) => $loan->items->whereNull('returned_at')->count()),
            'overdueCount' => $loans->filter->isOverdue()->count(),
            'limit' => app(BorrowingEligibilityService::class)->maxCopies(),
        ];
    }
};
