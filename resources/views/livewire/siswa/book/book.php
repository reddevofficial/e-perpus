<?php

use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\Loan;
use App\Services\Student\BookmarkService;
use App\Services\Student\ReadingProgressService;
use App\Support\Student\InteractsWithStudentArea;
use Illuminate\Database\Eloquent\Collection;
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
            'related' => $this->relatedBooks(),
            'recommended' => $this->recommendedBooks(),
        ];
    }

    /**
     * Same category, this book excluded — a quiet cross-sell at the bottom of the
     * page. One query, eight rows (two tidy rows of four), availability counted in SQL.
     *
     * @return Collection<int, Book>
     */
    private function relatedBooks()
    {
        if (! $this->book->category_id) {
            return $this->book->newCollection();
        }

        return Book::query()
            ->with(['author', 'category'])
            ->withCount(['copies as available_copies' => fn ($query) => $query->available()])
            ->where('category_id', $this->book->category_id)
            ->whereKeyNot($this->book->getKey())
            ->orderBy('title')
            ->limit(8)
            ->get();
    }

    /**
     * Bottom-of-page recommendations: same author first, topped up with the same
     * category and then with the most recent catalogue titles. Eight books at most,
     * the current book and anything already listed are never repeated.
     *
     * @return Collection<int, Book>
     */
    private function recommendedBooks()
    {
        $limit = 8;
        $excluded = [$this->book->getKey()];
        $picked = $this->book->newCollection();

        $stages = [
            fn () => $this->book->author_id
                ? Book::query()->where('author_id', $this->book->author_id)->orderBy('title')
                : null,
            fn () => $this->book->category_id
                ? Book::query()->where('category_id', $this->book->category_id)->orderBy('title')
                : null,
            fn () => Book::query()->orderByDesc('id'),
        ];

        foreach ($stages as $stage) {
            if ($picked->count() >= $limit) {
                break;
            }

            $query = $stage();

            if ($query === null) {
                continue;
            }

            $rows = $query
                ->with(['author', 'category'])
                ->withCount(['copies as available_copies' => fn ($copyQuery) => $copyQuery->available()])
                ->whereKeyNot($excluded)
                ->limit($limit - $picked->count())
                ->get();

            $picked = $picked->merge($rows);
            // Keep the current book (and anything already listed) out of the next
            // stage — replacing the list here would re-open the door to it.
            $excluded = array_values(array_unique([...$excluded, ...$picked->modelKeys()]));
        }

        return $picked;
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
