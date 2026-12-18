<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Salary;

class SalaryPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Salary $salary): bool
    {
        return $user->id === $salary->user_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Salary $salary): bool
    {
        return $user->id === $salary->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Salary $salary): bool
    {
        return $user->id === $salary->user_id;
    }
}
