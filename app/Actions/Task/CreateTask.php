<?php

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Services\TenantContext;

class CreateTask
{
    public function __construct(
        private TenantContext $tenantContext
    ) {}

    /**
     * Execute the action to create a new task.
     */
    public function execute(
        string $title,
        ?string $description,
        TaskStatus $status,
        int $creatorId,
        ?int $assignedUserId = null,
        ?string $dueDate = null
    ): Task {
        return Task::create([
            'tenant_id' => $this->tenantContext->id(),
            'title' => $title,
            'description' => $description,
            'status' => $status,
            'creator_id' => $creatorId,
            'assigned_user_id' => $assignedUserId,
            'due_date' => $dueDate,
        ]);
    }
}