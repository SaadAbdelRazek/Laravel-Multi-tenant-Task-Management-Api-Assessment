<?php

namespace App\Observers;

use App\Enums\AuditAction;
use App\Models\Task;
use App\Services\AuditLogService;

class TaskObserver
{
    public function __construct(
        private AuditLogService $auditLog
    ) {}

    /**
     * Handle the Task "created" event.
     */
    public function created(Task $task): void
    {
        $this->auditLog->log(
            auditable: $task,
            action: AuditAction::CREATED,
            newValues: $task->toArray()
        );
    }

    /**
     * Handle the Task "updated" event.
     */
    public function updated(Task $task): void
    {
        $this->auditLog->log(
            auditable: $task,
            action: AuditAction::UPDATED,
            oldValues: $task->getOriginal(),
            newValues: $task->getChanges()
        );
    }

    /**
     * Handle the Task "deleted" event.
     */
    public function deleted(Task $task): void
    {
        $this->auditLog->log(
            auditable: $task,
            action: AuditAction::DELETED,
            oldValues: $task->toArray()
        );
    }
}