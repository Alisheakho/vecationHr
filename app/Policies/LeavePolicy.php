<?php

namespace App\Policies;

use App\Models\Leave;
use App\Models\User;

class LeavePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_leaves');
    }

    public function view(User $user, Leave $leave): bool
    {
        return $user->can('view_leaves');
    }

    public function create(User $user): bool
    {
        return $user->can('create_leaves');
    }

    public function update(User $user, Leave $leave): bool
    {
        return $user->can('approve_leaves');
    }

    public function delete(User $user, Leave $leave): bool
    {
        return $user->can('delete_leaves');
    }
}
