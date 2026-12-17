<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Visit;

class VisitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('visits.view');
    }

    public function view(User $user, Visit $visit): bool
    {
        return $user->can('visits.view');
    }

    public function create(User $user): bool
    {
        return $user->can('visits.create');
    }

    public function update(User $user, Visit $visit): bool
    {
        return false;
    }

    public function delete(User $user, Visit $visit): bool
    {
        return false;
    }
}
