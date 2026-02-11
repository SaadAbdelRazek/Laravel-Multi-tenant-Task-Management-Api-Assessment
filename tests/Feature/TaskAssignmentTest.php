<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAssignmentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that task can be assigned to user in same tenant.
     */
    public function test_can_assign_task_to_user_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->for($tenant)->admin()->create();
        $member = User::factory()->for($tenant)->member()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $admin->id,
        ]);

        $this->actingAs($admin);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->patchJson("/api/tasks/{$task->id}/assign", [
                'assigned_user_id' => $member->id,
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assigned_user_id' => $member->id,
        ]);
    }

    /**
     * Test that task cannot be assigned to user from different tenant.
     */
    public function test_cannot_assign_task_to_user_from_different_tenant(): void
    {
        $tenantA = Tenant::factory()->create();
        $adminA = User::factory()->for($tenantA)->admin()->create();
        $taskA = Task::factory()->create([
            'tenant_id' => $tenantA->id,
            'creator_id' => $adminA->id,
        ]);

        $tenantB = Tenant::factory()->create();
        $userB = User::factory()->for($tenantB)->member()->create();

        $this->actingAs($adminA);

        $response = $this->withHeader('X-Tenant-ID', $tenantA->id)
            ->patchJson("/api/tasks/{$taskA->id}/assign", [
                'assigned_user_id' => $userB->id,
            ]);

        // Should fail validation
        $response->assertStatus(422);
    }

    /**
     * Test that task assignment can be removed (unassign).
     */
    public function test_task_can_be_unassigned(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->for($tenant)->admin()->create();
        $member = User::factory()->for($tenant)->member()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $admin->id,
            'assigned_user_id' => $member->id,
        ]);

        $this->actingAs($admin);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->patchJson("/api/tasks/{$task->id}/assign", [
                'assigned_user_id' => null,
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assigned_user_id' => null,
        ]);
    }

    /**
     * Test that member can assign tasks they created.
     */
    public function test_member_can_assign_task_they_created(): void
    {
        $tenant = Tenant::factory()->create();
        $member1 = User::factory()->for($tenant)->member()->create();
        $member2 = User::factory()->for($tenant)->member()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member1->id,
        ]);

        $this->actingAs($member1);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->patchJson("/api/tasks/{$task->id}/assign", [
                'assigned_user_id' => $member2->id,
            ]);

        $response->assertStatus(200);
    }

    /**
     * Test that member cannot assign tasks they didn't create or aren't assigned to.
     */
    public function test_member_cannot_assign_other_users_task(): void
    {
        $tenant = Tenant::factory()->create();
        $member1 = User::factory()->for($tenant)->member()->create();
        $member2 = User::factory()->for($tenant)->member()->create();
        $member3 = User::factory()->for($tenant)->member()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member2->id,
        ]);

        $this->actingAs($member1);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->patchJson("/api/tasks/{$task->id}/assign", [
                'assigned_user_id' => $member3->id,
            ]);

        $response->assertStatus(403);
    }
}