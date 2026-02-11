<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TaskFilterService
{
    /**
     * Build a filtered query for tasks based on user permissions and filters.
     */
    public function buildQuery(
        User $user,
        ?string $status = null,
        ?int $assignedUserId = null,
        ?string $dueDateStart = null,
        ?string $dueDateEnd = null
    ): Builder {
        $query = Task::query()
            ->with(['creator:id,name,email', 'assignedUser:id,name,email'])
            ->visibleTo($user);

        // Apply filters
        $query->byStatus($status)
              ->byAssignedUser($assignedUserId)
              ->byDueDateRange($dueDateStart, $dueDateEnd);

        return $query;
    }
}