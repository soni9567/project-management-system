<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, ?string $email = null): User
    {
        return User::factory()->create([
            'name' => ucfirst(str_replace('_', ' ', $role)),
            'email' => $email ?? $role . '.' . uniqid() . '@example.test',
            'password' => 'Password123!',
            'role' => $role,
        ]);
    }

    private function makeProject(User $creator, array $attributes = []): Project
    {
        return Project::create(array_merge([
            'title' => 'Test Project',
            'description' => 'Project for automated testing',
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'created_by' => $creator->id,
        ], $attributes));
    }

    private function addDeveloper(
        Project $project,
        User $developer,
        User $assignedBy
    ): void {
        $project->developers()->attach($developer->id, [
            'assigned_by' => $assignedBy->id,
        ]);
    }

    private function makeTask(
        Project $project,
        User $developer,
        User $creator,
        array $attributes = []
    ): Task {
        return Task::create(array_merge([
            'title' => 'Test Task',
            'description' => 'Task for automated testing',
            'project_id' => $project->id,
            'assigned_to' => $developer->id,
            'created_by' => $creator->id,
            'priority' => 'medium',
            'status' => 'todo',
            'due_date' => now()->addDays(3)->toDateString(),
        ], $attributes));
    }

    // 1. Authentication: Login and logout.
    public function test_user_can_login_and_logout(): void
    {
        $user = $this->makeUser('admin', 'admin-test@example.test');

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'Password123!',
            'device_name' => 'automated-test',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role'],
            ]);

        $token = $response->json('token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk();


        // Extract the Sanctum personal access token ID.
        $tokenId = (int) explode('|', $token, 2)[0];

        // Logout and revoke the token.
        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        // Confirm that the token was deleted from the database.
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenId,
        ]);

        // Reset cached authentication guards between test requests.
        $this->app['auth']->forgetGuards();

        // The revoked token must no longer authenticate the user.
        $this->withToken($token)
            ->getJson('/api/user')
            ->assertUnauthorized();

    }

    // 2. Project creation and ownership authorization.
    public function test_project_creation_and_ownership_rules(): void
    {
        $manager = $this->makeUser('project_manager');

        $developer = $this->makeUser('developer');

        $projectData = [
            'title' => 'Automated Test Project',
            'description' => 'Testing project authorization',
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(15)->toDateString(),
        ];

        $response = $this->actingAs($manager, 'sanctum')
            ->postJson('/api/projects', $projectData);

        $response->assertCreated()
            ->assertJsonPath('message', 'Project created successfully.');

        $projectId = $response->json('data.id');

        $this->assertDatabaseHas('projects', [
            'id' => $projectId,
            'created_by' => $manager->id,
        ]);

        // Developers cannot create projects.
        $this->actingAs($developer, 'sanctum')
            ->postJson('/api/projects', $projectData)
            ->assertForbidden();

        // Another manager cannot update this project.
        $otherManager = $this->makeUser('project_manager');

        $this->actingAs($otherManager, 'sanctum')
            ->putJson('/api/projects/' . $projectId, [
                'title' => 'Unauthorized Update',
            ])
            ->assertForbidden();
    }

    // 3. Project member assignment validation.
    public function test_only_valid_developers_can_be_assigned_to_projects(): void
    {
        $manager = $this->makeUser('project_manager');
        $developer = $this->makeUser('developer');

        $project = $this->makeProject($manager);

        // A manager cannot be assigned as a developer.
        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/projects/' . $project->id . '/members', [
                'developer_ids' => [$manager->id],
            ])
            ->assertUnprocessable();

        // A valid developer can be assigned.
        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/projects/' . $project->id . '/members', [
                'developer_ids' => [$developer->id],
            ])
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Developers assigned successfully.'
            );

        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'developer_id' => $developer->id,
            'assigned_by' => $manager->id,
        ]);
    }

    // 4. Task creation and business validation.
    public function test_task_creation_requires_project_membership_and_valid_due_date(): void
    {
        $manager = $this->makeUser('project_manager');
        $developer = $this->makeUser('developer');
        $unassignedDeveloper = $this->makeUser('developer');

        $project = $this->makeProject($manager);

        $this->addDeveloper($project, $developer, $manager);

        $validTask = [
            'title' => 'Valid Task',
            'description' => 'Valid task description',
            'project_id' => $project->id,
            'assigned_to' => $developer->id,
            'priority' => 'high',
            'status' => 'todo',
            'due_date' => now()->addDays(3)->toDateString(),
        ];

        // Valid task creation.
        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/tasks', $validTask)
            ->assertCreated()
            ->assertJsonPath('data.priority', 'high');

        // A non-member developer cannot receive the task.
        $invalidAssignment = $validTask;
        $invalidAssignment['assigned_to'] = $unassignedDeveloper->id;

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/tasks', $invalidAssignment)
            ->assertUnprocessable();

        // Due date cannot exceed project end date.
        $invalidDate = $validTask;
        $invalidDate['due_date'] = now()->addDays(30)->toDateString();

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/tasks', $invalidDate)
            ->assertUnprocessable();
    }

    // 5. Developer task ownership and status rules.
    public function test_developer_task_status_rules_and_delete_restriction(): void
    {
        $manager = $this->makeUser('project_manager');
        $developer = $this->makeUser('developer');

        $project = $this->makeProject($manager);

        $this->addDeveloper($project, $developer, $manager);

        $task = $this->makeTask(
            $project,
            $developer,
            $manager
        );

        $this->actingAs($developer, 'sanctum');

        // Todo -> Completed directly is forbidden.
        $this->patchJson('/api/tasks/' . $task->id . '/status', [
            'status' => 'completed',
        ])->assertUnprocessable();

        // Todo -> In Progress is permitted.
        $this->patchJson('/api/tasks/' . $task->id . '/status', [
            'status' => 'in_progress',
        ])->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        // In Progress -> Completed is permitted.
        $this->patchJson('/api/tasks/' . $task->id . '/status', [
            'status' => 'completed',
        ])->assertOk()
            ->assertJsonPath('data.status', 'completed');

        // Developer cannot reopen a completed task.
        $this->patchJson('/api/tasks/' . $task->id . '/status', [
            'status' => 'todo',
        ])->assertUnprocessable();

        // Developer cannot delete tasks.
        $this->deleteJson('/api/tasks/' . $task->id)
            ->assertForbidden();

        // Project Manager can reopen a completed task.
        $this->actingAs($manager, 'sanctum')
            ->patchJson('/api/tasks/' . $task->id . '/status', [
                'status' => 'todo',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'todo');
    }

    // 6. Unauthorized task access.
    public function test_developer_cannot_access_another_developers_task(): void
    {
        $manager = $this->makeUser('project_manager');
        $developerOne = $this->makeUser('developer');
        $developerTwo = $this->makeUser('developer');

        $project = $this->makeProject($manager);

        $this->addDeveloper($project, $developerOne, $manager);

        $task = $this->makeTask(
            $project,
            $developerOne,
            $manager
        );

        $this->actingAs($developerTwo, 'sanctum')
            ->getJson('/api/tasks/' . $task->id)
            ->assertForbidden();

        $this->actingAs($developerTwo, 'sanctum')
            ->putJson('/api/tasks/' . $task->id, [
                'title' => 'Unauthorized task update',
            ])
            ->assertForbidden();
    }

    // 7. Task listing search and filters.
    public function test_task_listing_supports_search_filters_and_pagination(): void
    {
        $admin = $this->makeUser('admin');
        $developer = $this->makeUser('developer');

        $project = $this->makeProject($admin);

        $alphaTask = $this->makeTask(
            $project,
            $developer,
            $admin,
            [
                'title' => 'Alpha Testing Task',
                'priority' => 'high',
                'status' => 'todo',
            ]
        );

        $this->makeTask(
            $project,
            $developer,
            $admin,
            [
                'title' => 'Beta Development Task',
                'priority' => 'low',
                'status' => 'in_progress',
            ]
        );

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/tasks?search=Alpha&priority=high&status=todo&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $alphaTask->id)
            ->assertJsonPath('data.0.title', 'Alpha Testing Task');
    }

    // 8. Task comments and authorization.
    public function test_assigned_developer_can_comment_but_unassigned_developer_cannot(): void
    {
        $manager = $this->makeUser('project_manager');
        $developer = $this->makeUser('developer');
        $otherDeveloper = $this->makeUser('developer');

        $project = $this->makeProject($manager);

        $this->addDeveloper($project, $developer, $manager);

        $task = $this->makeTask(
            $project,
            $developer,
            $manager
        );

        $this->actingAs($developer, 'sanctum')
            ->postJson('/api/tasks/' . $task->id . '/comments', [
                'body' => 'Automated test comment.',
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Comment added successfully.');

        $this->assertDatabaseHas('task_comments', [
            'task_id' => $task->id,
            'user_id' => $developer->id,
            'body' => 'Automated test comment.',
        ]);

        $this->actingAs($otherDeveloper, 'sanctum')
            ->postJson('/api/tasks/' . $task->id . '/comments', [
                'body' => 'Unauthorized comment.',
            ])
            ->assertForbidden();
    }

    // 9. Dashboard statistics and empty project calculation.
    public function test_dashboard_calculates_statistics_and_empty_project_progress(): void
    {
        $admin = $this->makeUser('admin');

        $projectWithTasks = $this->makeProject($admin, [
            'title' => 'Project With Tasks',
        ]);

        $emptyProject = $this->makeProject($admin, [
            'title' => 'Empty Project',
        ]);

        $this->makeTask(
            $projectWithTasks,
            $admin,
            $admin,
            [
                'title' => 'Completed Task',
                'status' => 'completed',
                'due_date' => now()->subDay()->toDateString(),
            ]
        );

        $this->makeTask(
            $projectWithTasks,
            $admin,
            $admin,
            [
                'title' => 'Overdue Pending Task',
                'status' => 'todo',
                'due_date' => now()->subDay()->toDateString(),
            ]
        );

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_projects', 2)
            ->assertJsonPath('data.total_tasks', 2)
            ->assertJsonPath('data.completed_tasks', 1)
            ->assertJsonPath('data.pending_tasks', 1)
            ->assertJsonPath('data.overdue_tasks', 1);

        $completion = collect(
            $response->json('data.project_wise_completion')
        )->keyBy('project_id');

        $this->assertEquals(
            0,
            $completion[$emptyProject->id]['completion_percentage']
        );

        $this->assertEquals(
            50,
            $completion[$projectWithTasks->id]['completion_percentage']
        );
    }

    // 10. Admin can manage users (Create, Read, Update, Delete).
    public function test_admin_can_manage_users(): void
    {
        $admin = $this->makeUser('admin');

        // Admin can view users.
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/users')
            ->assertOk();

        // Admin can create a new user.
        $createResponse = $this->postJson('/api/users', [
            'name' => 'New Developer',
            'email' => 'newdeveloper@example.test',
            'password' => 'Password123!',
            'role' => 'developer',
        ]);

        $createResponse->assertCreated();

        $userId = $createResponse->json('data.id');

        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'email' => 'newdeveloper@example.test',
            'role' => 'developer',
        ]);

        // Admin can view a specific user.
        $this->getJson('/api/users/' . $userId)
            ->assertOk();

        // Admin can update the user.
        $this->putJson('/api/users/' . $userId, [
            'name' => 'Updated Developer',
        ])->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'name' => 'Updated Developer',
        ]);

        // Admin can delete the user.
        $this->deleteJson('/api/users/' . $userId)
            ->assertOk();

        $this->assertDatabaseMissing('users', [
            'id' => $userId,
        ]);
    }

    // 11. Only Admin can access User Management APIs.
    public function test_only_admin_can_access_user_management(): void
    {
        $manager = $this->makeUser('project_manager');
        $developer = $this->makeUser('developer');

        // Project Manager cannot access users.
        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/users')
            ->assertForbidden();

        // Developer cannot access users.
        $this->actingAs($developer, 'sanctum')
            ->getJson('/api/users')
            ->assertForbidden();

        // Project Manager cannot create users.
        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/users', [
                'name' => 'Unauthorized User',
                'email' => 'unauthorized@example.test',
                'password' => 'Password123!',
                'role' => 'developer',
            ])
            ->assertForbidden();
    }

    // 12. User creation validation.
    public function test_user_creation_rejects_duplicate_email_and_invalid_role(): void
    {
        $admin = $this->makeUser('admin');

        $existingUser = $this->makeUser(
            'developer',
            'existing@example.test'
        );

        // Duplicate email must be rejected.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/users', [
                'name' => 'Duplicate User',
                'email' => $existingUser->email,
                'password' => 'Password123!',
                'role' => 'developer',
            ])
            ->assertUnprocessable();

        // Invalid role must be rejected.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/users', [
                'name' => 'Invalid Role User',
                'email' => 'invalidrole@example.test',
                'password' => 'Password123!',
                'role' => 'super_admin',
            ])
            ->assertUnprocessable();
    }

    // 13. Admin cannot delete or demote their own account.
    public function test_admin_cannot_delete_or_demote_own_account(): void
    {
        $admin = $this->makeUser('admin');

        // Admin cannot demote their own account.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/users/' . $admin->id, [
                'role' => 'developer',
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);

        // Admin cannot delete their own account.
        $this->deleteJson('/api/users/' . $admin->id)
            ->assertStatus(422);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);
    }

}
