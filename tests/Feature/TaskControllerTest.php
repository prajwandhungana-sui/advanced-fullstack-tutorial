<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_ajax_returns_filtered_task_data_without_user_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['name' => 'Task Owner']);
        $matchingTasks = [];

        for ($index = 1; $index <= 12; $index++) {
            $task = $owner->tasks()->create([
                'title' => $index === 1 ? 'Prepare invoice' : "Invoice item {$index}",
                'status' => 'pending',
                'due_date' => $index === 1 ? '2026-12-25' : null,
            ]);
            $task->created_at = now()->subMinutes($index);
            $task->save();
            $matchingTasks[] = $task;
        }

        $owner->tasks()->create([
            'title' => 'Review schedule',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($admin)->get(route('tasks.index', [
            'search' => 'invoice',
            'page' => 2,
        ]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertOk()->assertExactJson([
            'data' => [
                [
                    'id' => $matchingTasks[10]->id,
                    'title' => 'Invoice item 11',
                    'status' => 'pending',
                    'due_date' => null,
                    'user_name' => 'Task Owner',
                ],
                [
                    'id' => $matchingTasks[11]->id,
                    'title' => 'Invoice item 12',
                    'status' => 'pending',
                    'due_date' => null,
                    'user_name' => 'Task Owner',
                ],
            ],
            'current_page' => 2,
            'last_page' => 2,
            'per_page' => 10,
            'from' => 11,
            'to' => 12,
            'total' => 12,
        ]);
    }

    public function test_index_renders_search_and_delete_modal_for_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $firstTask = $admin->tasks()->create([
            'title' => 'Task 1',
            'status' => 'pending',
        ]);

        for ($index = 2; $index <= 11; $index++) {
            $admin->tasks()->create([
                'title' => "Task {$index}",
                'status' => 'pending',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('id="search"', false)
            ->assertSee('id="task-modal"', false)
            ->assertSee('js/tasks.js', false)
            ->assertSee('data-page="2"', false)
            ->assertSee('Showing 1 to 10 of 11 tasks')
            ->assertSee('data-delete-task-id="'.$firstTask->id.'"', false);
    }

    public function test_delete_confirmation_is_forbidden_for_non_admin_users(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Protected task',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('tasks.delete-confirmation', $task))
            ->assertForbidden();
    }

    public function test_ajax_delete_is_forbidden_for_non_admin_users(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Protected task',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->delete(route('tasks.destroy', $task), [], [
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Protected task',
        ]);
    }

    public function test_delete_confirmation_renders_a_csrf_protected_form_for_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $task = $admin->tasks()->create([
            'title' => 'Task to delete',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('tasks.delete-confirmation', $task))
            ->assertOk()
            ->assertSee('Task to delete')
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('action="'.route('tasks.destroy', $task).'"', false);
    }

    public function test_ajax_delete_returns_no_content_and_removes_the_task(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $task = $admin->tasks()->create([
            'title' => 'Task to delete',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->delete(route('tasks.destroy', $task), [], [
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertNoContent();

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
    }
}
