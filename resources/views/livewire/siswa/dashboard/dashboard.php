<?php

use App\Services\Student\BookmarkService;
use App\Services\Student\StudentDashboardService;
use App\Support\Student\InteractsWithStudentArea;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Student dashboard (/siswa), the landing page of the student area.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;

    public function with(): array
    {
        $uuid = $this->studentUuid();

        return app(StudentDashboardService::class)->forDashboard($uuid, auth()->user()?->name)
            + ['bookmarked' => app(BookmarkService::class)->bookmarkedIds($uuid)];
    }
};
