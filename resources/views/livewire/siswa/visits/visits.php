<?php

use App\Models\Visit;
use App\Support\Student\InteractsWithStudentArea;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * “Riwayat kunjungan” — the days the student was in the library, as recorded
 * from their card at the desk.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;
    use WithPagination;

    public function with(): array
    {
        $visits = Visit::query()->where('student_uuid', $this->studentUuid());

        return [
            'total' => $visits->clone()->count(),
            'thisMonth' => $visits->clone()
                ->whereBetween('visit_date', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])
                ->count(),
            'visits' => $visits->clone()
                ->with('borrowingRequest')
                ->orderByDesc('visit_date')
                ->paginate(10),
        ];
    }
};
