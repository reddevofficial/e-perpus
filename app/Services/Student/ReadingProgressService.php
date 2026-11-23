<?php

namespace App\Services\Student;

use App\Models\Book;
use App\Models\ReadingProgress;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reading progress (0–100) per student and book. The value is set by the
 * student from the book detail page; nothing is inferred or faked.
 */
class ReadingProgressService
{
    public function forBook(string $uuid, int $bookId): ?ReadingProgress
    {
        return ReadingProgress::query()->forStudent($uuid)->where('book_id', $bookId)->first();
    }

    public function update(string $uuid, int $bookId, int $progress): ReadingProgress
    {
        return ReadingProgress::updateOrCreate(
            ['student_uuid' => $uuid, 'book_id' => $bookId],
            ['progress' => max(0, min(100, $progress)), 'last_read_at' => now()],
        );
    }

    /**
     * Books the student started but has not finished.
     *
     * @return Collection<int, ReadingProgress>
     */
    public function unfinished(string $uuid, int $limit = 4): Collection
    {
        return ReadingProgress::query()
            ->forStudent($uuid)
            ->unfinished()
            ->with(['book.author'])
            ->orderByDesc('last_read_at')
            ->limit($limit)
            ->get();
    }

    /** @return array{started: int, finished: int, average: int} */
    public function summary(string $uuid): array
    {
        $rows = ReadingProgress::query()->forStudent($uuid)->get();

        return [
            'started' => $rows->count(),
            'finished' => $rows->where('progress', '>=', 100)->count(),
            'average' => $rows->isEmpty() ? 0 : (int) round($rows->avg('progress')),
        ];
    }

    public function percentFor(string $uuid, Book $book): int
    {
        return (int) ($this->forBook($uuid, $book->getKey())?->progress ?? 0);
    }
}
