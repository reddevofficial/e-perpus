<?php

namespace App\Services\Student;

use App\Models\Bookmark;
use Illuminate\Support\Collection;

/**
 * Bookmarks (favourites) of a student, keyed by attendance UUID.
 */
class BookmarkService
{
    public function isBookmarked(string $uuid, int $bookId): bool
    {
        return Bookmark::query()->forStudent($uuid)->where('book_id', $bookId)->exists();
    }

    /**
     * Adds the bookmark when missing, removes it when present.
     *
     * @return bool true when the book is now bookmarked
     */
    public function toggle(string $uuid, int $bookId): bool
    {
        $existing = Bookmark::query()->forStudent($uuid)->where('book_id', $bookId)->first();

        if ($existing) {
            $existing->delete();

            return false;
        }

        Bookmark::create([
            'student_uuid' => $uuid,
            'book_id' => $bookId,
        ]);

        return true;
    }

    /**
     * Book ids the student saved, used to render filled bookmark icons.
     *
     * @return Collection<int, int>
     */
    public function bookmarkedIds(string $uuid): Collection
    {
        return Bookmark::query()
            ->forStudent($uuid)
            ->pluck('book_id')
            ->map(fn ($id) => (int) $id);
    }

    public function count(string $uuid): int
    {
        return Bookmark::query()->forStudent($uuid)->count();
    }
}
