<?php

namespace Tests\Unit;

use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function setTenantContext(Tenant $tenant): void
    {
        app(TenantContext::class)->setTenant($tenant);
    }

    /**
     * Test that admin can update any tenant task.
     */
    public function test_admin_can_update_any_tenant_task(): void
    {
        $tenant = Tenant::factory()->create();
        $this->setTenantContext($tenant);

        $admin = User::factory()->for($tenant)->admin()->create();
        $member = User::factory()->for($tenant)->member()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member->id,
        ]);

        $this->assertTrue($admin->can('update', $task));
    }

    /**
     * Test that member can only update their own or assigned tasks.
     */
    public function test_member_can_only_update_own_or_assigned_tasks(): void
    {
        $tenant = Tenant::factory()->create();
        $this->setTenantContext($tenant);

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

        $otherTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member2->id,
        ]);

        // Can update own task
        $this->assertTrue($member1->can('update', $ownTask));

        // Can update assigned task
        $this->assertTrue($member1->can('update', $assignedTask));

        // Cannot update other's task
        $this->assertFalse($member1->can('update', $otherTask));
    }

    /**
     * Test that member can only delete tasks they created.
     */
    public function test_member_can_only_delete_tasks_they_created(): void
    {
        $tenant = Tenant::factory()->create();
        $this->setTenantContext($tenant);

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

        // Can delete own task
        $this->assertTrue($member1->can('delete', $ownTask));

        // Cannot delete assigned task (only creator can delete)
        $this->assertFalse($member1->can('delete', $assignedTask));
    }

    /**
     * Test task visibility rules.
     */
    public function test_task_visibility_rules(): void
    {
        $tenant = Tenant::factory()->create();
        $this->setTenantContext($tenant);

        $admin = User::factory()->for($tenant)->admin()->create();
        $member = User::factory()->for($tenant)->member()->create();

        $adminTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $admin->id,
        ]);

        $memberTask = Task::factory()->create([
            'tenant_id' => $tenant->id,
            'creator_id' => $member->id,
        ]);

        // Admin can view all tasks
        $this->assertTrue($admin->can('view', $adminTask));
        $this->assertTrue($admin->can('view', $memberTask));

        // Member can view own task
        $this->assertTrue($member->can('view', $memberTask));

        // Member cannot view admin's task (not assigned)
        $this->assertFalse($member->can('view', $adminTask));
    }
}