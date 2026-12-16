<?php

use App\Services\Borrowing\TextbookService;
use App\Support\Student\InteractsWithStudentArea;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * “Buku paket” — the compulsory textbooks of the student's class: what is at
 * home, what is still at the library and what went back.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;

    public function with(TextbookService $textbooks): array
    {
        $uuid = $this->studentUuid();
        $className = $textbooks->classNameOf($uuid);
        $shelf = $textbooks->shelf($uuid, $className);
        $byStatus = $shelf->groupBy('status');

        return [
            'className' => $className,
            'total' => $shelf->count(),
            'held' => $byStatus->get('held', collect())->count(),
            'groups' => collect(['held', 'missing', 'returned'])
                ->mapWithKeys(fn (string $status): array => [$status => $byStatus->get($status, collect())])
                ->filter->isNotEmpty(),
        ];
    }
};
