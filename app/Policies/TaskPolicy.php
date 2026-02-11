<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use App\Services\AuditLogService;

class TaskPolicy
{
    public function __construct(
        private AuditLogService $auditLog
    ) {}

    /**
     * Determine if the user can view any tasks.
     */
    public function viewAny(User $user): bool
    {
        // All authenticated users can view tasks (filtered by role in query)
        return true;
    }

    /**
     * Determine if the user can view the task.
     */
    public function view(User $user, Task $task): bool
    {
        // Admins can view all tasks in their tenant
        if ($user->isAdmin()) {
            return true;
        }

        // Members can view tasks they created or are assigned to
        $canView = $task->creator_id === $user->id || $task->assigned_user_id === $user->id;

        if (!$canView) {
            $this->auditLog->logFailedAuthorization($task, 'view');
        }

        return $canView;
    }

    /**
     * Determine if the user can create tasks.
     */
    public function create(User $user): bool
    {
        // All authenticated users can create tasks
        return true;
    }

    /**
     * Determine if the user can update the task.
     */
    public function update(User $user, Task $task): bool
    {
        // Admins can update all tasks in their tenant
        if ($user->isAdmin()) {
            return true;
        }

        // Members can update tasks they created or are assigned to
        $canUpdate = $task->creator_id === $user->id || $task->assigned_user_id === $user->id;

        if (!$canUpdate) {
            $this->auditLog->logFailedAuthorization($task, 'update');
        }

        return $canUpdate;
    }

    /**
     * Determine if the user can delete the task.
     */
    public function delete(User $user, Task $task): bool
    {
        // Admins can delete all tasks in their tenant
        if ($user->isAdmin()) {
            return true;
        }

        // Members can only delete tasks they created
        $canDelete = $task->creator_id === $user->id;

        if (!$canDelete) {
            $this->auditLog->logFailedAuthorization($task, 'delete');
        }

        return $canDelete;
    }

    /**
     * Determine if the user can assign the task.
     */
    public function assign(User $user, Task $task): bool
    {
        // Admins can assign any task in their tenant
        if ($user->isAdmin()) {
            return true;
        }

        // Members can assign/unassign tasks they created or are already assigned to
        $canAssign = $task->creator_id === $user->id || $task->assigned_user_id === $user->id;

        if (!$canAssign) {
            $this->auditLog->logFailedAuthorization($task, 'assign');
        }

        return $canAssign;
    }
}