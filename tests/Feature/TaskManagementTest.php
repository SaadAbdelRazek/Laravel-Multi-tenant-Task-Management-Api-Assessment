<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that admin can view all tenant tasks.
     */
    public function test_admin_can_view_all_tenant_tasks(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->for($tenant)->admin()->create();
        $member = User::factory()->for($tenant)->member()->create();

        // Create tasks by different users
        $adminTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $admin->id,
            'title' => 'Admin Task',
        ]);

        $memberTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member->id,
            'title' => 'Member Task',
        ]);

        $this->actingAs($admin);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->getJson('/api/tasks');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
        $response->assertJsonFragment(['title' => 'Admin Task']);
        $response->assertJsonFragment(['title' => 'Member Task']);
    }

    /**
     * Test that member can only view their own and assigned tasks.
     */
    public function test_member_can_only_view_own_and_assigned_tasks(): void
    {
        $tenant = Tenant::factory()->create();
        $member1 = User::factory()->for($tenant)->member()->create();
        $member2 = User::factory()->for($tenant)->member()->create();

        // Task created by member1
        $ownTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member1->id,
            'title' => 'Own Task',
        ]);

        // Task assigned to member1
        $assignedTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member2->id,
            'assigned_user_id' => $member1->id,
            'title' => 'Assigned Task',
        ]);

        // Task created by member2 (not visible to member1)
        $otherTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member2->id,
            'title' => 'Other Task',
        ]);

        $this->actingAs($member1);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->getJson('/api/tasks');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
        $response->assertJsonFragment(['title' => 'Own Task']);
        $response->assertJsonFragment(['title' => 'Assigned Task']);
        $response->assertJsonMissing(['title' => 'Other Task']);
    }

    /**
     * Test that member cannot access other users' tasks.
     */
    public function test_member_cannot_access_other_users_tasks(): void
    {
        $tenant = Tenant::factory()->create();
        $member1 = User::factory()->for($tenant)->member()->create();
        $member2 = User::factory()->for($tenant)->member()->create();

        $otherTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member2->id,
        ]);

        $this->actingAs($member1);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->getJson("/api/tasks/{$otherTask->id}");

        $response->assertStatus(403);
    }

    /**
     * Test task filtering respects tenant boundaries.
     */
    public function test_task_filtering_respects_tenant_boundaries(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->for($tenant)->admin()->create();

        // Create tasks with different statuses
        Task::factory()->pending()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $admin->id,
        ]);

        Task::factory()->completed()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $admin->id,
        ]);

        $this->actingAs($admin);

        // Filter by pending status
        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->getJson('/api/tasks?status=pending');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonFragment(['status' => 'pending']);
    }

    /**
     * Test member can update their own tasks.
     */
    public function test_member_can_update_own_task(): void
    {
        $tenant = Tenant::factory()->create();
        $member = User::factory()->for($tenant)->member()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member->id,
            'title' => 'Original Title',
        ]);

        $this->actingAs($member);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->putJson("/api/tasks/{$task->id}", [
                'title' => 'Updated Title',
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated Title',
        ]);
    }

    /**
     * Test member cannot update other users' tasks.
     */
    public function test_member_cannot_update_other_users_task(): void
    {
        $tenant = Tenant::factory()->create();
        $member1 = User::factory()->for($tenant)->member()->create();
        $member2 = User::factory()->for($tenant)->member()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member2->id,
        ]);

        $this->actingAs($member1);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->putJson("/api/tasks/{$task->id}", [
                'title' => 'Hacked Title',
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test member can only delete their own tasks.
     */
    public function test_member_can_only_delete_own_tasks(): void
    {
        $tenant = Tenant::factory()->create();
        $member1 = User::factory()->for($tenant)->member()->create();
        $member2 = User::factory()->for($tenant)->member()->create();

        $ownTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member1->id,
        ]);

        $assignedTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member2->id,
            'assigned_user_id' => $member1->id,
        ]);

        $this->actingAs($member1);

        // Can delete own task
        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->deleteJson("/api/tasks/{$ownTask->id}");
        $response->assertStatus(200);

        // Cannot delete assigned task (not creator)
        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->deleteJson("/api/tasks/{$assignedTask->id}");
        $response->assertStatus(403);
    }
}