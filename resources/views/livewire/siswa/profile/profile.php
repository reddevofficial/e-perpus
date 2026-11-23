<?php

use App\DTOs\StudentData;
use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Services\Student\StudentLookupService;
use App\Services\Student\StudentPhotoService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * “Profil & pengaturan” — identity read live from the attendance database and
 * the photo from the attendance website. Neither the attendance database nor
 * its API is ever written to.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    public function with(): array
    {
        $user = Auth::user();
        $uuid = (string) $user?->student_uuid;

        abort_if($uuid === '', 403, 'This account is not linked to a student.');

        $student = $this->identity($uuid);

        return [
            'user' => $user,
            'student' => $student,
            'photoUrl' => $this->photo($uuid, $student?->nipd ?? $user?->nipd, $student?->photoPath),
            'loansTotal' => Loan::query()->where('student_uuid', $uuid)->count(),
            'loansActive' => Loan::query()
                ->where('student_uuid', $uuid)
                ->where('status', LoanStatus::Active)
                ->count(),
            'loansOverdue' => LoanItem::query()
                ->whereNull('returned_at')
                ->whereHas('loan', fn ($query) => $query->where('student_uuid', $uuid)->overdue())
                ->count(),
        ];
    }

    /**
     * When the attendance database is unreachable the page still renders,
     * using what E-Perpus already knows about the account.
     */
    private function identity(string $uuid): ?StudentData
    {
        try {
            return app(StudentLookupService::class)->findOrNull($uuid);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Photo from the attendance website. A failure only means the initials
     * monogram is shown instead.
     */
    private function photo(string $uuid, ?string $nipd, ?string $photoPath = null): ?string
    {
        try {
            return app(StudentPhotoService::class)->urlFor($uuid, $nipd, $photoPath);
        } catch (Throwable) {
            return null;
        }
    }
};
