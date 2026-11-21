<?php

namespace App\Exceptions;

use RuntimeException;

class BorrowingNotAllowedException extends RuntimeException
{
    public static function limitReached(int $limit): self
    {
        return new self("The student has reached the borrowing limit of {$limit} book(s).");
    }

    public static function overdueBooks(): self
    {
        return new self('The student has overdue books and must return them before borrowing again.');
    }

    public static function requestNotPending(): self
    {
        return new self('This borrowing request is no longer pending.');
    }

    public static function noCopiesSelected(): self
    {
        return new self('Select at least one physical copy to lend.');
    }

    public static function multipleCopiesSameBook(): self
    {
        return new self('Library rules allow only one copy of the same title per borrowing transaction.');
    }
}
