<?php

namespace App\Services\Student;

use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\ReadingProgress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read-only data for the student dashboard (/siswa).
 *
 * Every figure is derived from real records:
 *  - loans and loan items (borrowing, returns, overdue)
 *  - reading_progress (started / finished / continue reading)
 *  - bookmarks (saved books)
 * Nothing here is invented; empty arrays are returned when there is no data so
 * the UI can show an honest empty state.
 */
class StudentDashboardService
{
    public function __construct(
        private readonly ReadingProgressService $progress,
        private readonly BookmarkService $bookmarks,
    ) {}

    public function greeting(): string
    {
        $hour = (int) now()->format('G');

        return match (true) {
            $hour < 11 => __('siswa.greetings.morning'),
            $hour < 15 => __('siswa.greetings.noon'),
            $hour < 19 => __('siswa.greetings.afternoon'),
            default => __('siswa.greetings.evening'),
        };
    }

    /**
     * @return array{
     *     greeting: string,
     *     stats: array<string, int>,
     *     featured: ?Book,
     *     recommended: Collection<int, Book>,
     *     popular: Collection<int, Book>,
     *     continueReading: Collection<int, ReadingProgress>,
     *     notifications: Collection<int, array<string, mixed>>
     * }
     */
    public function forDashboard(string $uuid, ?string $name = null): array
    {
        return [
            'greeting' => $this->greeting(),
            'firstName' => $name ? str($name)->before(' ')->toString() : 'Siswa',
            'stats' => $this->stats($uuid),
            'featured' => $this->featured(),
            'recommended' => $this->recommended($uuid),
            'popular' => $this->popular(),
            'continueReading' => $this->progress->unfinished($uuid),
            'notifications' => $this->notifications($uuid),
        ];
    }

    /**
     * @return array{books_read: int, reading: int, saved: int, activity: int}
     */
    public function stats(string $uuid): array
    {
        $activeLoans = Loan::query()
            ->where('student_uuid', $uuid)
            ->where('status', LoanStatus::Active)
            ->count();

        $progressRows = $this->progress->summary($uuid);

        return [
            'books_read' => $this->readBooksQuery($uuid)->distinct()->count('book_copies.book_id'),
            'reading' => max($activeLoans, $progressRows['started'] - $progressRows['finished']),
            'saved' => $this->bookmarks->count($uuid),
            'activity' => $this->activityLast30Days($uuid),
        ];
    }

    /** Most borrowed title overall; falls back to the newest book. */
    public function featured(): ?Book
    {
        return Book::query()
            ->with(['author', 'category'])
            ->withCount('loanItems')
            ->has('copies')
            ->orderByDesc('loan_items_count')
            ->orderBy('title')
            ->first()
            ?? Book::query()->with(['author', 'category'])->latest('id')->first();
    }

    /**
     * Available books, preferring categories the student has already borrowed.
     *
     * @return Collection<int, Book>
     */
    public function recommended(string $uuid, int $limit = 4): Collection
    {
        $categories = $this->readBooksQuery($uuid)
            ->distinct()
            ->pluck('book_copies.book_id')
            ->unique()
            ->values();

        $preferred = Book::query()
            ->whereIn('id', $categories)
            ->pluck('category_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $onLoan = LoanItem::query()
            ->whereNull('returned_at')
            ->whereHas('loan', fn (Builder $query) => $query->where('student_uuid', $uuid))
            ->join('book_copies', 'book_copies.id', '=', 'loan_items.book_copy_id')
            ->pluck('book_copies.book_id')
            ->all();

        return Book::query()
            ->with(['author', 'category'])
            ->withCount(['copies as available_copies_count' => fn (Builder $query) => $query->available()])
            ->whereHas('copies', fn (Builder $query) => $query->where('status', BookCopyStatus::Available))
            ->when($onLoan !== [], fn (Builder $query) => $query->whereNotIn('id', $onLoan))
            ->when($preferred !== [], fn (Builder $query) => $query->orderByRaw(
                'CASE WHEN category_id IN ('.implode(',', array_fill(0, count($preferred), '?')).') THEN 0 ELSE 1 END',
                $preferred,
            ))
            ->withCount('loanItems')
            ->orderByDesc('loan_items_count')
            ->orderBy('title')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Book>
     */
    public function popular(int $limit = 5): Collection
    {
        return Book::query()
            ->with(['author', 'category'])
            ->withCount('loanItems')
            ->has('loanItems')
            ->orderByDesc('loan_items_count')
            ->orderBy('title')
            ->limit($limit)
            ->get();
    }

    /**
     * Notifications are derived from real circulation state (no read/unread
     * column yet): overdue loans and loans due within three days.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function notifications(string $uuid): Collection
    {
        $loans = Loan::query()
            ->where('student_uuid', $uuid)
            ->where('status', LoanStatus::Active)
            ->with(['items.bookCopy.book'])
            ->orderBy('due_date')
            ->get();

        $items = collect();

        foreach ($loans as $loan) {
            $titles = $loan->items
                ->map(fn ($item) => $item->bookCopy?->book?->title)
                ->filter()
                ->values();

            if ($titles->isEmpty()) {
                continue;
            }

            if ($loan->isOverdue()) {
                $items->push([
                    'tone' => 'danger',
                    'title' => __('siswa.notifications.overdue_title'),
                    'body' => __('siswa.notifications.overdue_body', [
                        'title' => $titles->first(),
                        'days' => $loan->daysOverdue(),
                    ]),
                    'url' => route('siswa.loans'),
                ]);

                continue;
            }

            $daysLeft = (int) today()->diffInDays($loan->due_date, false);

            if ($daysLeft <= 3) {
                $items->push([
                    'tone' => 'warning',
                    'title' => __('siswa.notifications.due_soon_title'),
                    'body' => $daysLeft === 0
                        ? __('siswa.notifications.due_today_body', ['title' => $titles->first()])
                        : __('siswa.notifications.due_soon_body', ['title' => $titles->first(), 'days' => $daysLeft]),
                    'url' => route('siswa.loans'),
                ]);
            }
        }

        return $items;
    }

    private function readBooksQuery(string $uuid): Builder
    {
        return LoanItem::query()
            ->join('loans', 'loans.id', '=', 'loan_items.loan_id')
            ->join('book_copies', 'book_copies.id', '=', 'loan_items.book_copy_id')
            ->where('loans.student_uuid', $uuid)
            ->whereNotNull('loan_items.returned_at');
    }

    private function activityLast30Days(string $uuid): int
    {
        return LoanItem::query()
            ->whereNotNull('returned_at')
            ->where('returned_at', '>=', now()->subDays(30))
            ->whereHas('loan', fn (Builder $query) => $query->where('student_uuid', $uuid))
            ->count();
    }
}
