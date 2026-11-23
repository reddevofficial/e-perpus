<?php

use App\Models\ReadingProgress;
use App\Services\Student\ReadingProgressService;
use App\Support\Student\InteractsWithStudentArea;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * “Progres baca” — how far the student is in each book. Progress is entered by
 * the student on the book detail page, so this page never invents numbers.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;

    public function with(): array
    {
        $uuid = $this->studentUuid();
        $service = app(ReadingProgressService::class);

        /** @var Collection<int, ReadingProgress> $rows */
        $rows = ReadingProgress::query()
            ->forStudent($uuid)
            ->with(['book.author'])
            ->orderByDesc('last_read_at')
            ->get();

        return [
            'rows' => $rows,
            'summary' => $service->summary($uuid),
        ];
    }
};
