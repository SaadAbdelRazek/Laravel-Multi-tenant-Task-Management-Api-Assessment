<?php

namespace App\Observers;

use App\Enums\AuditAction;
use App\Models\User;
use App\Services\AuditLogService;

class UserObserver
{
    public function __construct(
        private AuditLogService $auditLog
    ) {}

    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        $this->auditLog->log(
            auditable: $user,
            action: AuditAction::CREATED,
            newValues: $user->only(['id', 'name', 'email', 'role'])
        );
    }

    /**
     * Handle the User "deleted" event.
     */
    public function deleted(User $user): void
    {
        $this->auditLog->log(
            auditable: $user,
            action: AuditAction::DELETED,
            oldValues: $user->only(['id', 'name', 'email', 'role'])
        );
    }
}