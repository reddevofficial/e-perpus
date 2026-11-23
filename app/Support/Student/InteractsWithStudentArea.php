<?php

namespace App\Support\Student;

use App\Services\Student\BookmarkService;
use Illuminate\Support\Facades\Auth;

/**
 * Shared behaviour for the student Livewire components: resolve the signed-in
 * student's attendance UUID and toggle bookmarks.
 */
trait InteractsWithStudentArea
{
    protected function studentUuid(): string
    {
        $uuid = (string) Auth::user()?->student_uuid;

        abort_if($uuid === '', 403, 'This account is not linked to a student.');

        return $uuid;
    }

    /**
     * Bookmark toggle used by book cards across the dashboard, catalogue and
     * bookmarks pages.
     */
    public function toggleBookmark(int $bookId): void
    {
        $saved = app(BookmarkService::class)->toggle($this->studentUuid(), $bookId);

        $this->dispatch('notify', message: $saved
            ? 'Buku disimpan ke bookmark.'
            : 'Bookmark dihapus.');
    }
}
