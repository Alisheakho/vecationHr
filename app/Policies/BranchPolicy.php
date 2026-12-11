<?php

namespace App\Policies;

use App\Models\User;

class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage_branches_ranks');
    }

    public function create(User $user): bool
    {
        return $user->can('manage_branches_ranks');
    }

    public function update(User $user): bool
    {
        return $user->can('manage_branches_ranks');
    }

    public function delete(User $user): bool
    {
        return $user->can('manage_branches_ranks');
    }
}
