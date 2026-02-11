<?php

namespace App\Http\Controllers\Api;

use App\Actions\Task\AssignTask;
use App\Actions\Task\CreateTask;
use App\Actions\Task\DeleteTask;
use App\Actions\Task\UpdateTask;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\CreateTaskRequest;
use App\Http\Requests\Task\FilterTasksRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Models\Task;
use Illuminate\Validation\Rule;
use App\Services\TaskFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private CreateTask $createTask,
        private UpdateTask $updateTask,
        private DeleteTask $deleteTask,
        private AssignTask $assignTask,
        private TaskFilterService $filterService
    ) {}

    /**
     * Display a listing of tasks with optional filters.
     */
    public function index(FilterTasksRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Task::class);

        $query = $this->filterService->buildQuery(
            user: Auth::user(),
            status: $request->input('status'),
            assignedUserId: $request->input('assigned_user_id'),
            dueDateStart: $request->input('due_date_start'),
            dueDateEnd: $request->input('due_date_end')
        );

        $tasks = $query->orderBy('created_at', 'desc')->get();

        return TaskResource::collection($tasks);
    }

    /**
     * Store a newly created task.
     */
    public function store(CreateTaskRequest $request): JsonResponse
    {
        $status = $request->input('status') 
            ? TaskStatus::from($request->input('status'))
            : TaskStatus::PENDING;

        $task = $this->createTask->execute(
            title: $request->input('title'),
            description: $request->input('description'),
            status: $status,
            creatorId: Auth::id(),
            assignedUserId: $request->input('assigned_user_id'),
            dueDate: $request->input('due_date')
        );

        // Load relationships for response
        $task->load(['creator', 'assignedUser']);

        return response()->json([
            'message' => 'Task created successfully.',
            'data' => new TaskResource($task)
        ], 201);
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        $task->load(['creator', 'assignedUser']);

        return response()->json([
            'data' => new TaskResource($task)
        ]);
    }

    /**
     * Update the specified task.
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $status = $request->input('status') 
            ? TaskStatus::from($request->input('status'))
            : null;

        $task = $this->updateTask->execute(
            task: $task,
            title: $request->input('title'),
            description: $request->input('description'),
            status: $status,
            assignedUserId: $request->input('assigned_user_id'),
            dueDate: $request->input('due_date')
        );

        $task->load(['creator', 'assignedUser']);

        return response()->json([
            'message' => 'Task updated successfully.',
            'data' => new TaskResource($task)
        ]);
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $this->deleteTask->execute($task);

        return response()->json([
            'message' => 'Task deleted successfully.'
        ]);
    }

    /**
     * Assign a task to a user.
     */
   public function assign(Request $request, Task $task): JsonResponse
{
    $this->authorize('assign', $task);

    // الحصول على معرف المستأجر الحالي من السيرفس
    $currentTenantId = app(\App\Services\TenantContext::class)->id();

    $request->validate([
        'assigned_user_id' => [
            'nullable',
            'integer',
            // التعديل الجوهري هنا:
            Rule::exists('users', 'id')->where(function ($query) use ($currentTenantId) {
                return $query->where('tenant_id', $currentTenantId);
            }),
        ]
    ]);

    $task = $this->assignTask->execute(
        task: $task,
        assignedUserId: $request->input('assigned_user_id')
    );

    $task->load(['creator', 'assignedUser']);

    return response()->json([
        'message' => 'Task assignment updated successfully.',
        'data' => new TaskResource($task)
    ]);
}
}