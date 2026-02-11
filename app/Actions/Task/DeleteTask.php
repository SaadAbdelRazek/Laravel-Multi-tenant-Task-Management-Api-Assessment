<?php

namespace App\Actions\Task;

use App\Models\Task;

class DeleteTask
{
    /**
     * Execute the action to delete a task.
     */
    public function execute(Task $task): bool
    {
        return $task->delete();
    }
}