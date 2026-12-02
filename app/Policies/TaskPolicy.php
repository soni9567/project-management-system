<?php
namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isProjectManager()) {
            return $task->project->created_by === $user->id;
        }

        return $user->isDeveloper()
            && $task->assigned_to === $user->id;
    }

    public function create(User $user, mixed $project): bool
    {
        return $user->isAdmin()
            || (
                $user->isProjectManager()
                && $project->created_by === $user->id
            );
    }

    public function update(User $user, Task $task): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isProjectManager()) {
            return $task->project->created_by === $user->id;
        }

        return $user->isDeveloper()
            && $task->assigned_to === $user->id;
    }

    public function updateStatus(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->isAdmin()
            || (
                $user->isProjectManager()
                && $task->project->created_by === $user->id
            );
    }

    public function comment(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }
}
