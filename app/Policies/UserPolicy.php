<?php

namespace App\Policies;

use App\Models\User;
use App\Services\AuditLogService;

class UserPolicy
{
    public function __construct(
        private AuditLogService $auditLog
    ) {}

    /**
     * Determine if the user can view any users.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if the user can view another user.
     */
    public function view(User $user, User $model): bool
    {
        // Users can view themselves
        if ($user->id === $model->id) {
            return true;
        }

        // Admins can view all users in their tenant
        return $user->isAdmin();
    }

    /**
     * Determine if the user can create users.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if the user can delete another user.
     */
    public function delete(User $user, User $model): bool
    {
        // Can't delete yourself
        if ($user->id === $model->id) {
            return false;
        }

        // Only admins can delete users
        if (!$user->isAdmin()) {
            $this->auditLog->logFailedAuthorization($model, 'delete');
            return false;
        }

        // Ensure both users belong to the same tenant (global scope handles this)
        return true;
    }
}