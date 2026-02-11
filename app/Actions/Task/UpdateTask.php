<?php

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Models\Task;

class UpdateTask
{
    /**
     * Execute the action to update a task.
     */
    public function execute(
        Task $task,
        ?string $title = null,
        ?string $description = null,
        ?TaskStatus $status = null,
        ?int $assignedUserId = null,
        ?string $dueDate = null
    ): Task {
        $data = array_filter([
            'title' => $title,
            'description' => $description,
            'status' => $status,
            'assigned_user_id' => $assignedUserId,
            'due_date' => $dueDate,
        ], fn($value) => $value !== null);

        $task->update($data);

        return $task->fresh();
    }
}