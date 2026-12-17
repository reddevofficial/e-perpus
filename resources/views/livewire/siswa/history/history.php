<?php

use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Support\Student\InteractsWithStudentArea;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * “Riwayat baca” — completed loans, ten per page.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;
    use WithPagination;

    public function with(): array
    {
        $uuid = $this->studentUuid();

        return [
            'loans' => Loan::query()
                ->where('student_uuid', $uuid)
                ->where('status', LoanStatus::Completed)
                ->with(['items.bookCopy', 'items.book'])
                ->orderByDesc('returned_at')
                ->paginate(10),
            'totalLoans' => Loan::query()->where('student_uuid', $uuid)->count(),
        ];
    }
};
