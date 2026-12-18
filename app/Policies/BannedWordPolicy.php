<?php

namespace App\Policies;

use App\Models\User;
use App\Models\BannedWord;

class BannedWordPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, BannedWord $bannedWord): bool
    {
        return true; // All authenticated users can view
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
    public function update(User $user, BannedWord $bannedWord): bool
    {
        return $user->id === $bannedWord->created_by;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, BannedWord $bannedWord): bool
    {
        return $user->id === $bannedWord->created_by;
    }
}
