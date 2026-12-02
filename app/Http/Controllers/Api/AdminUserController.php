<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    // List users with search, role filter and pagination.
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        $users = $query->latest()
            ->paginate(min(max((int) $request->input('per_page', 15), 1), 100));

        return UserResource::collection($users);
    }

    // Create a user.
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return response()->json([
            'message' => 'User created successfully.',
            'data' => new UserResource($user),
        ], 201);
    }

    // View a user.
    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    // Update a user.
    public function update(
        UpdateUserRequest $request,
        User $user
    ): JsonResponse {
        $data = $request->validated();

        // Prevent an admin from removing their own admin role.
        if (
            $user->id === $request->user()->id
            && isset($data['role'])
            && $data['role'] !== User::ROLE_ADMIN
        ) {
            return response()->json([
                'message' => 'You cannot remove your own administrator role.',
            ], 422);
        }

        // Prevent removal of the last administrator.
        if (
            isset($data['role'])
            && $user->isAdmin()
            && $data['role'] !== User::ROLE_ADMIN
            && User::where('role', User::ROLE_ADMIN)->count() <= 1
        ) {
            return response()->json([
                'message' => 'The last administrator cannot be demoted.',
            ], 422);
        }

        $user->update($data);

        return response()->json([
            'message' => 'User updated successfully.',
            'data' => new UserResource($user->fresh()),
        ]);
    }

    // Delete a user safely.
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'You cannot delete your own account.',
            ], 422);
        }

        if (
            $user->isAdmin()
            && User::where('role', User::ROLE_ADMIN)->count() <= 1
        ) {
            return response()->json([
                'message' => 'The last administrator cannot be deleted.',
            ], 422);
        }

        // Check references before deletion to preserve database integrity.
        $hasRelations =
            $user->createdProjects()->exists()
            || $user->assignedProjects()->exists()
            || $user->assignedTasks()->exists()
            || $user->createdTasks()->exists()
            || $user->taskComments()->exists()
            || \DB::table('project_members')
                ->where('assigned_by', $user->id)
                ->exists();

        if ($hasRelations) {
            return response()->json([
                'message' => 'This user is linked to existing projects, assignments, tasks or comments. Reassign or remove those records before deletion.',
            ], 409);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully.',
        ]);
    }
}
