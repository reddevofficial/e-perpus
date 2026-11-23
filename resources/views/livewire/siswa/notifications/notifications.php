<?php

use App\Services\Student\StudentDashboardService;
use App\Support\Student\InteractsWithStudentArea;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * “Notifikasi” — derived from real circulation state (overdue and due-soon
 * loans). There is no notifications table yet, so nothing is marked read.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;

    public function with(): array
    {
        return [
            'notifications' => app(StudentDashboardService::class)->notifications($this->studentUuid()),
        ];
    }
};
