<?php

namespace App\Services\Borrowing;

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\BorrowingNotAllowedException;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\LoanItem;
use App\Services\Student\StudentLookupService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Buku paket: the compulsory textbooks of a class.
 *
 * They never count towards the general loan limit. Their own limit is the
 * number of textbooks for the student's class, one copy of each.
 */
class TextbookService
{
    public function __construct(
        private readonly StudentLookupService $students,
    ) {}

    /**
     * The textbooks a student of this class must borrow.
     *
     * @return EloquentCollection<int, Book>
     */
    public function forClass(?string $className): EloquentCollection
    {
        return Book::query()
            ->textbooks()
            ->with('author')
            ->withCount('availableCopies')
            ->orderBy('title')
            ->get()
            ->filter(fn (Book $book): bool => $book->isTextbookForClass($className))
            ->values();
    }

    /**
     * Textbooks the student should have but does not hold right now.
     *
     * @return EloquentCollection<int, Book>
     */
    public function notHeld(string $studentUuid, ?string $className): EloquentCollection
    {
        $held = $this->heldBookIds($studentUuid);

        return $this->forClass($className)
            ->reject(fn (Book $book): bool => in_array($book->getKey(), $held, true))
            ->values();
    }

    /** True while the desk has a textbook to hand out to this student. */
    public function hasLendable(string $studentUuid, ?string $className): bool
    {
        return $this->notHeld($studentUuid, $className)
            ->contains(fn (Book $book): bool => $book->available_copies_count > 0);
    }

    /**
     * Every textbook of the class with what happened to the student's copy.
     * Textbooks of an earlier class stay listed until they are returned, so a
     * forgotten book never drops out of sight.
     *
     * @return Collection<int, array{book: Book, item: ?LoanItem, status: 'held'|'returned'|'missing'}>
     */
    public function shelf(string $studentUuid, ?string $className): Collection
    {
        $items = LoanItem::query()
            ->whereHas('loan', fn (Builder $query) => $query->where('student_uuid', $studentUuid))
            ->where(fn (Builder $query) => $query
                ->whereHas('loan', fn (Builder $loan) => $loan->textbooks())
                ->orWhereHas('bookCopy.book', fn (Builder $book) => $book->textbooks()))
            // A title deleted from the catalogue still has to come back.
            ->with(['loan', 'bookCopy.book' => fn ($query) => $query->withTrashed()->with('author')])
            ->orderByDesc('id')
            ->get()
            ->filter(fn (LoanItem $item): bool => $item->bookCopy?->book !== null)
            // An open copy wins over an older, returned one of the same title.
            ->sortBy(fn (LoanItem $item): int => $item->isReturned() ? 1 : 0)
            ->unique(fn (LoanItem $item): int => $item->bookCopy->book_id)
            ->keyBy(fn (LoanItem $item): int => $item->bookCopy->book_id);

        $required = $this->forClass($className);

        $leftOver = $items
            ->reject(fn (LoanItem $item): bool => $item->isReturned())
            ->map(fn (LoanItem $item): Book => $item->bookCopy->book)
            ->except($required->modelKeys());

        return $required
            ->toBase()
            ->concat($leftOver->values())
            ->map(function (Book $book) use ($items): array {
                $item = $items->get($book->getKey());

                return [
                    'book' => $book,
                    'item' => $item,
                    'status' => match (true) {
                        $item === null => 'missing',
                        $item->isReturned() => 'returned',
                        default => 'held',
                    },
                ];
            })
            ->values();
    }

    /**
     * @param  Collection<int, BookCopy>  $copies
     *
     * @throws BorrowingNotAllowedException
     */
    public function assertMayLend(string $studentUuid, ?string $className, Collection $copies): void
    {
        $copies->loadMissing('book');

        foreach ($copies as $copy) {
            if (! $copy->book?->isTextbookForClass($className)) {
                throw BorrowingNotAllowedException::notATextbookForClass((string) $copy->book?->title, $className);
            }
        }

        if ($copies->pluck('book_id')->duplicates()->isNotEmpty()) {
            throw BorrowingNotAllowedException::textbookTwice();
        }

        $held = $this->heldBookIds($studentUuid);
        $again = $copies->first(fn (BookCopy $copy): bool => in_array($copy->book_id, $held, true));

        if ($again) {
            throw BorrowingNotAllowedException::textbookAlreadyHeld($again->book->title);
        }
    }

    /** Textbooks are lent until the school year ends on 30 June. */
    public function defaultDueDate(): Carbon
    {
        $end = Carbon::create(today()->year, 6, 30)->startOfDay();

        return today()->gte($end) ? $end->addYear() : $end;
    }

    /**
     * The student's current class, or null while the attendance database
     * cannot tell. Cached: the student area asks for it on every visit.
     */
    public function classNameOf(string $studentUuid): ?string
    {
        $cached = Cache::get($key = 'student-class:'.$studentUuid);

        if (is_string($cached)) {
            return $cached !== '' ? $cached : null;
        }

        try {
            $className = (string) $this->students->findOrNull($studentUuid)?->className;
        } catch (AttendanceDatabaseUnavailableException) {
            Cache::put($key, '', now()->addMinute());

            return null;
        }

        Cache::put($key, $className, now()->addMinutes(10));

        return $className !== '' ? $className : null;
    }

    /**
     * Choices for "which classes must borrow this book": whole grades and the
     * programmes inside them, taken from the real class names.
     *
     * @param  array<int, string>  $keep  values to offer even when no class has them (anymore)
     * @return array<string, array<string, string>>
     */
    public function classChoices(array $keep = []): array
    {
        $words = collect(Cache::remember(
            'textbook-class-names',
            now()->addMinute(),
            fn (): array => array_values($this->students->classOptions()),
        ))->map(fn (string $name): array => preg_split('/\s+/', trim($name)) ?: []);

        $grades = $words->map(fn (array $parts): string => $parts[0] ?? '')->filter()->unique()->sort()->values();
        $programmes = $words
            ->filter(fn (array $parts): bool => count($parts) > 1)
            ->map(fn (array $parts): string => $parts[0].' '.$parts[1])
            ->unique()
            ->sort()
            ->values();
        $other = collect($keep)->diff($grades)->diff($programmes);

        return array_filter([
            'Semua jurusan' => $grades->mapWithKeys(fn (string $grade): array => [$grade => "Semua kelas {$grade}"])->all(),
            'Per jurusan' => $programmes->mapWithKeys(fn (string $name): array => [$name => $name])->all(),
            'Lainnya' => $other->mapWithKeys(fn (string $name): array => [$name => $name])->all(),
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function heldBookIds(string $studentUuid): array
    {
        return LoanItem::query()
            ->whereNull('loan_items.returned_at')
            ->whereHas('loan', fn (Builder $query) => $query->where('student_uuid', $studentUuid))
            ->join('book_copies', 'book_copies.id', '=', 'loan_items.book_copy_id')
            ->pluck('book_copies.book_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
