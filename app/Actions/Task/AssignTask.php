<?php

namespace App\Actions\Task;

use App\Models\Task;

class AssignTask
{
    /**
     * Execute the action to assign a task to a user.
     */
    public function execute(Task $task, ?int $assignedUserId): Task
    {
        $task->update([
            'assigned_user_id' => $assignedUserId,
        ]);

        return $task->fresh();
    }
}