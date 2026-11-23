<?php

use App\Models\Book;
use App\Models\Bookmark;
use App\Services\Student\BookmarkService;
use App\Support\Student\InteractsWithStudentArea;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * “Bookmark” — books the student saved for later.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;

    public function with(): array
    {
        $uuid = $this->studentUuid();

        /** @var Collection<int, Book> $books */
        $books = Book::query()
            ->with(['author', 'category'])
            ->withCount(['copies as available_copies_count' => fn ($query) => $query->available()])
            ->whereIn('id', Bookmark::query()->forStudent($uuid)->pluck('book_id'))
            ->orderBy('title')
            ->get();

        return [
            'books' => $books,
            'bookmarked' => app(BookmarkService::class)->bookmarkedIds($uuid),
        ];
    }
};
