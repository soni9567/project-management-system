<?php
namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isProjectManager()) {
            return $project->created_by === $user->id;
        }

        return $user->isDeveloper()
            && $project->developers()
                ->where('users.id', $user->id)
                ->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isProjectManager();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->isAdmin()
            || (
                $user->isProjectManager()
                && $project->created_by === $user->id
            );
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->isAdmin()
            || (
                $user->isProjectManager()
                && $project->created_by === $user->id
            );
    }


    public function manageMembers(
        User $user,
        Project $project
    ): bool {
        return $user->isAdmin()
            || (
                $user->isProjectManager()
                && $project->created_by === $user->id
            );
    }

}
