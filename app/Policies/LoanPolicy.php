<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('loans.view');
    }

    public function view(User $user, Loan $loan): bool
    {
        return $user->can('loans.view');
    }

    public function create(User $user): bool
    {
        return $user->can('loans.create');
    }

    public function update(User $user, Loan $loan): bool
    {
        return false;
    }

    public function delete(User $user, Loan $loan): bool
    {
        return false;
    }

    public function return(User $user, Loan $loan): bool
    {
        return $user->can('loans.return');
    }
}
