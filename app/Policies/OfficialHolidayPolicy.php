<?php

namespace App\Policies;

use App\Models\User;

class OfficialHolidayPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage_holidays');
    }

    public function create(User $user): bool
    {
        return $user->can('manage_holidays');
    }

    public function update(User $user): bool
    {
        return $user->can('manage_holidays');
    }

    public function delete(User $user): bool
    {
        return $user->can('manage_holidays');
    }
}
