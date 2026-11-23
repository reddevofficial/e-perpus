<?php

use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\Loan;
use App\Services\Student\BookmarkService;
use App\Services\Student\ReadingProgressService;
use App\Support\Student\InteractsWithStudentArea;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Book detail (/siswa/buku/{book}) with bookmark toggle and reading progress.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;

    public Book $book;

    public int $readingProgress = 0;

    public function mount(Book $book): void
    {
        $this->book = $book->load(['author', 'publisher', 'category']);
        $this->readingProgress = app(ReadingProgressService::class)
            ->percentFor($this->studentUuid(), $this->book);
    }

    public function saveProgress(): void
    {
        $this->validate([
            'readingProgress' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        app(ReadingProgressService::class)->update(
            $this->studentUuid(),
            $this->book->getKey(),
            $this->readingProgress,
        );

        $this->dispatch('notify', message: __('siswa.book.progress_saved', ['percent' => $this->readingProgress]));
    }

    public function with(): array
    {
        return [
            'available' => $this->book->copies()->available()->count(),
            'total' => $this->book->copies()->count(),
            'isBorrowedByMe' => $this->isBorrowedByMe(),
            'bookmarked' => app(BookmarkService::class)->isBookmarked($this->studentUuid(), $this->book->getKey()),
            'loanItemsCount' => $this->book->loanItems()->count(),
        ];
    }

    private function isBorrowedByMe(): bool
    {
        return Loan::query()
            ->where('student_uuid', $this->studentUuid())
            ->where('status', LoanStatus::Active)
            ->whereHas('items.bookCopy', fn ($query) => $query->where('book_id', $this->book->getKey()))
            ->exists();
    }
};
