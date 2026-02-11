<?php

namespace App\Actions\User;

use App\Models\User;

class DeleteUser
{
    /**
     * Execute the action to delete a user.
     */
    public function execute(User $user): bool
    {
        return $user->delete();
    }
}