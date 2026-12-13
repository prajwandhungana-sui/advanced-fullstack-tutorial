<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthenticationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/tasks')->assertRedirect('/login');
    }

    public function test_user_can_view_all_tasks_but_not_management_controls(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $owner->tasks()->create([
            'title' => 'Owned task',
            'status' => 'pending',
        ]);
        $task = $other->tasks()->create([
            'title' => 'Other task',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->get('/tasks')
            ->assertOk()
            ->assertSee('Owned task')
            ->assertSee('Other task')
            ->assertSee('User')
            ->assertDontSee('Create Task')
            ->assertDontSee('Edit');

        $this->get("/tasks/{$task->id}")
            ->assertOk()
            ->assertSee('Other task')
            ->assertDontSee('Edit Task');
    }

    public function test_regular_user_cannot_create_update_or_delete_tasks(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Protected task',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get('/tasks/create')
            ->assertRedirect('/tasks');

        $this->post('/tasks', [
            'title' => 'Unauthorized task',
            'status' => 'pending',
        ])->assertRedirect('/tasks');

        $this->get("/tasks/{$task->id}/edit")
            ->assertRedirect('/tasks');

        $this->put("/tasks/{$task->id}", [
            'title' => 'Changed task',
            'status' => 'completed',
        ])->assertRedirect('/tasks');

        $this->delete("/tasks/{$task->id}")
            ->assertRedirect('/tasks');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Protected task',
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('tasks', [
            'title' => 'Unauthorized task',
        ]);
    }

    public function test_only_admins_are_authorized_to_manage_tasks(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $task = $user->tasks()->create([
            'title' => 'Permission check task',
            'status' => 'pending',
        ]);

        $this->assertTrue(Gate::forUser($user)->allows('view-all-tasks'));
        $this->assertFalse(Gate::forUser($user)->allows('manage-all-tasks'));
        $this->assertFalse(Gate::forUser($user)->allows('manage-task', $task));
        $this->assertTrue(Gate::forUser($admin)->allows('view-all-tasks'));
        $this->assertTrue(Gate::forUser($admin)->allows('manage-all-tasks'));
        $this->assertTrue(Gate::forUser($admin)->allows('manage-task', $task));
    }

    public function test_admin_can_view_and_manage_every_task(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();

        $task = $owner->tasks()->create([
            'title' => 'Admin-visible task',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get('/tasks')
            ->assertOk()
            ->assertSee('Admin-visible task')
            ->assertSee('Admin')
            ->assertSee('Create Task');

        $this->actingAs($admin)
            ->get("/tasks/{$task->id}/edit")
            ->assertOk();
    }

    public function test_admin_can_create_update_and_delete_tasks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $task = $owner->tasks()->create([
            'title' => 'Task before update',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post('/tasks', [
                'title' => 'Admin-created task',
                'status' => 'pending',
            ])
            ->assertRedirect('/tasks');

        $createdTask = Task::where('title', 'Admin-created task')->firstOrFail();
        $this->assertDatabaseHas('tasks', [
            'id' => $createdTask->id,
            'user_id' => $admin->id,
        ]);

        $this->put("/tasks/{$task->id}", [
            'title' => 'Updated by admin',
            'status' => 'completed',
        ])->assertRedirect('/tasks');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated by admin',
            'status' => 'completed',
        ]);

        $this->delete("/tasks/{$task->id}")
            ->assertRedirect('/tasks');

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_api_users_can_view_all_tasks_but_cannot_manage_them(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();
        $task = $owner->tasks()->create([
            'title' => 'API-visible task',
            'status' => 'pending',
        ]);

        $this->actingAs($viewer)
            ->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonFragment(['title' => 'API-visible task']);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonFragment(['title' => 'API-visible task']);

        $this->postJson('/api/tasks', [
            'title' => 'API unauthorized task',
            'status' => 'pending',
        ])->assertForbidden();

        $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'API modified task',
            'status' => 'completed',
        ])->assertForbidden();

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'API-visible task',
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('tasks', [
            'title' => 'API unauthorized task',
        ]);
    }

    public function test_api_task_endpoints_require_authentication(): void
    {
        $this->getJson('/api/tasks')
            ->assertUnauthorized();
    }

    public function test_api_admin_can_create_and_manage_tasks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $task = $owner->tasks()->create([
            'title' => 'API task before update',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->postJson('/api/tasks', [
                'title' => 'API task created by admin',
                'status' => 'pending',
            ])
            ->assertCreated();

        $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'API task updated by admin',
            'status' => 'completed',
        ])->assertOk();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'API task updated by admin',
            'status' => 'completed',
        ]);

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
    }
}
