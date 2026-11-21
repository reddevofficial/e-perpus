<?php

namespace App\Policies;

use App\Models\BookCopy;
use App\Models\User;

class BookCopyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('book_copies.view');
    }

    public function view(User $user, BookCopy $copy): bool
    {
        return $user->can('book_copies.view');
    }

    public function create(User $user): bool
    {
        return $user->can('book_copies.create');
    }

    public function update(User $user, BookCopy $copy): bool
    {
        return $user->can('book_copies.update');
    }

    public function delete(User $user, BookCopy $copy): bool
    {
        return $user->can('book_copies.delete');
    }
}
