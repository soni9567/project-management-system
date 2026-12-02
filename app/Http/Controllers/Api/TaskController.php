<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    // List tasks with database-level filters and pagination.
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Task::query()
            ->with(['project', 'assignedTo', 'creator'])
            ->withCount('comments');

        // Role-based visibility.
        if ($user->isDeveloper()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isProjectManager()) {
            $query->whereHas('project', function ($builder) use ($user) {
                $builder->where('created_by', $user->id);
            });
        }

        // Search by task title.
        $search = $request->input('search')
            ?? $request->input('title');

        if ($search !== null && trim($search) !== '') {
            $query->where('title', 'LIKE', '%' . trim($search) . '%');
        }

        // Filter by project.
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }

        // Filter by assigned developer.
        if ($request->filled('developer_id')) {
            $query->where('assigned_to', $request->input('developer_id'));
        }

        // Filter by status.
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by priority.
        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        $perPage = min(
            max((int) $request->input('per_page', 15), 1),
            100
        );

        $tasks = $query
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return TaskResource::collection($tasks);
    }

    // Create a task.
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $data = $request->validated();

        $project = Project::findOrFail($data['project_id']);

        Gate::authorize('create', [Task::class, $project]);

        $task = Task::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        $task->load(['project', 'assignedTo', 'creator'])
            ->loadCount('comments');

        return response()->json([
            'message' => 'Task created successfully.',
            'data' => new TaskResource($task),
        ], 201);
    }

    // View a single task.
    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);

        $task->load([
            'project',
            'assignedTo',
            'creator',
            'comments.user'
        ])
            ->loadCount('comments');

        return new TaskResource($task);
    }

    // Update task details.
    public function update(
        UpdateTaskRequest $request,
        Task $task
    ): JsonResponse {
        $task->update($request->validated());

        $task->load(['project', 'assignedTo', 'creator'])
            ->loadCount('comments');

        return response()->json([
            'message' => 'Task updated successfully.',
            'data' => new TaskResource($task),
        ]);
    }

    // Update task status with business-rule enforcement.
    public function updateStatus(
        UpdateTaskStatusRequest $request,
        Task $task
    ): JsonResponse {
        $user = $request->user();

        $newStatus = $request->validated('status');
        $currentStatus = $task->status;

        // Developers cannot move directly from Todo to Completed.
        if (
            $user->isDeveloper()
            && $currentStatus === 'todo'
            && $newStatus === 'completed'
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    'Developers cannot move a task directly from Todo to Completed. Move it to In Progress first.',
                ],
            ]);
        }

        // Only Admin or Project Manager can reopen completed tasks.
        if (
            $currentStatus === 'completed'
            && $newStatus !== 'completed'
            && !$user->isAdmin()
            && !$user->isProjectManager()
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    'Only Admin or Project Manager can reopen a completed task.',
                ],
            ]);
        }

        $task->update([
            'status' => $newStatus,
        ]);

        $task->load(['project', 'assignedTo', 'creator']);

        return response()->json([
            'message' => 'Task status updated successfully.',
            'data' => new TaskResource($task),
        ]);
    }

    // Delete task. Developers are denied by TaskPolicy.
    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully.',
        ]);
    }
}