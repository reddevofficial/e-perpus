<?php

namespace App\Policies;

use App\Models\BorrowingRequest;
use App\Models\User;

class BorrowingRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('borrowing_requests.view');
    }

    public function view(User $user, BorrowingRequest $request): bool
    {
        return $user->can('borrowing_requests.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, BorrowingRequest $request): bool
    {
        return $user->can('borrowing_requests.process');
    }

    public function delete(User $user, BorrowingRequest $request): bool
    {
        return false;
    }

    public function process(User $user, BorrowingRequest $request): bool
    {
        return $user->can('borrowing_requests.process');
    }

    public function reject(User $user, BorrowingRequest $request): bool
    {
        return $user->can('borrowing_requests.reject');
    }
}
