<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Determine which projects the user can see.
        $projectsQuery = Project::query();

        if ($user->isProjectManager()) {
            $projectsQuery->where('created_by', $user->id);
        } elseif ($user->isDeveloper()) {
            $projectsQuery->whereHas(
                'developers',
                fn ($query) => $query->where('users.id', $user->id)
            );
        }

        // Dashboard task scope.
        $visibleTaskScope = function ($query) use ($user) {
            if ($user->isDeveloper()) {
                $query->where('assigned_to', $user->id);
            }
        };

        // Project-wise task counts.
        $projects = $projectsQuery
            ->withCount([
                'tasks as total_tasks' => $visibleTaskScope,

                'tasks as completed_tasks' => function ($query) use ($visibleTaskScope) {
                    $visibleTaskScope($query);
                    $query->where('status', 'completed');
                },
            ])
            ->get();

        // All tasks visible to the current user.
        $tasksQuery = Task::query();

        if ($user->isProjectManager()) {
            $tasksQuery->whereHas('project', function ($query) use ($user) {
                $query->where('created_by', $user->id);
            });
        } elseif ($user->isDeveloper()) {
            $tasksQuery->where('assigned_to', $user->id);
        }

        $totalTasks = (clone $tasksQuery)->count();

        $completedTasks = (clone $tasksQuery)
            ->where('status', 'completed')
            ->count();

        $pendingTasks = (clone $tasksQuery)
            ->whereIn('status', ['todo', 'in_progress'])
            ->count();

        $overdueTasks = (clone $tasksQuery)
            ->where('due_date', '<', now()->toDateString())
            ->where('status', '!=', 'completed')
            ->count();

        // Calculate project completion percentage.
        $projectCompletion = $projects->map(function ($project) {
            $total = (int) $project->total_tasks;
            $completed = (int) $project->completed_tasks;

            return [
                'project_id' => $project->id,
                'project_title' => $project->title,
                'total_tasks' => $total,
                'completed_tasks' => $completed,

                'completion_percentage' => $total > 0
                    ? round(($completed / $total) * 100, 2)
                    : 0,
            ];
        });

        return response()->json([
            'data' => [
                'total_projects' => $projects->count(),
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'pending_tasks' => $pendingTasks,
                'overdue_tasks' => $overdueTasks,

                'project_wise_completion' => $projectCompletion,
            ],
        ]);
    }
}
