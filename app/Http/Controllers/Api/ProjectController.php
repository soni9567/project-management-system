<?php
namespace App\Http\Controllers\Api;

use App\Http\Requests\AssignProjectMembersRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    // List projects visible to the logged-in user.
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Project::query()
            ->with('creator')
            ->withCount('tasks');

        if ($user->isProjectManager()) {
            $query->where('created_by', $user->id);
        } elseif ($user->isDeveloper()) {
            $query->whereHas('developers', function ($builder) use ($user) {
                $builder->where('users.id', $user->id);
            });
        }

        $projects = $query
            ->latest()
            ->paginate(15);

        return ProjectResource::collection($projects);
    }

    // Create a project.
    public function store(StoreProjectRequest $request): JsonResponse
    {
        Gate::authorize('create', Project::class);

        $project = Project::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $project->load('creator')->loadCount('tasks');

        return response()->json([
            'message' => 'Project created successfully.',
            'data' => new ProjectResource($project),
        ], 201);
    }

    // Show project details.
    public function show(Project $project): ProjectResource
    {
        Gate::authorize('view', $project);

        $project->load(['creator', 'developers'])
            ->loadCount('tasks');

        return new ProjectResource($project);
    }

    // Update project.
    public function update(
        UpdateProjectRequest $request,
        Project $project
    ): JsonResponse {
        Gate::authorize('update', $project);

        $project->update($request->validated());

        $project->load('creator')->loadCount('tasks');

        return response()->json([
            'message' => 'Project updated successfully.',
            'data' => new ProjectResource($project),
        ]);
    }

    // Delete project.
    public function destroy(Project $project): JsonResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return response()->json([
            'message' => 'Project deleted successfully.',
        ]);
    }


    public function assignMembers(
        AssignProjectMembersRequest $request,
        Project $project
    ): JsonResponse {

        $assignments = collect(
            $request->validated('developer_ids')
        )->mapWithKeys(function ($developerId) use ($request) {
            return [
                $developerId => [
                    'assigned_by' => $request->user()->id,
                ],
            ];
        })->all();

        DB::transaction(function () use ($project, $assignments) {
            $project->developers()
                ->syncWithoutDetaching($assignments);
        });

        $project->load([
            'creator',
            'developers'
        ])->loadCount('tasks');

        return response()->json([
            'message' => 'Developers assigned successfully.',
            'data' => new \App\Http\Resources\ProjectResource($project),
        ], 200);
    }

}
