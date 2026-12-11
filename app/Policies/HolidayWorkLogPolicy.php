<?php

namespace App\Policies;

use App\Models\User;

class HolidayWorkLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage_holiday_work');
    }

    public function create(User $user): bool
    {
        return $user->can('manage_holiday_work');
    }

    public function update(User $user): bool
    {
        return $user->can('manage_holiday_work');
    }

    public function delete(User $user): bool
    {
        return $user->can('manage_holiday_work');
    }
}
