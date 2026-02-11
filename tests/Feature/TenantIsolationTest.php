<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that Tenant A cannot see Tenant B's tasks.
     */
    public function test_tenant_a_cannot_see_tenant_b_tasks(): void
    {
        // Create Tenant A with user and task
        $tenantA = Tenant::factory()->create(['subdomain' => 'tenant-a']);
        $userA = User::factory()->for($tenantA)->admin()->create();
        $taskA = Task::factory()->create([
            'tenant_id' => $tenantA->id,
            'creator_id' => $userA->id,
            'title' => 'Tenant A Task',
        ]);

        // Create Tenant B with user and task
        $tenantB = Tenant::factory()->create(['subdomain' => 'tenant-b']);
        $userB = User::factory()->for($tenantB)->admin()->create();
        $taskB = Task::factory()->create([
            'tenant_id' => $tenantB->id,
            'creator_id' => $userB->id,
            'title' => 'Tenant B Task',
        ]);

        // Login as user from Tenant A
        $this->actingAs($userA);

        // Request tasks with Tenant A context
        $response = $this->withHeader('X-Tenant-ID', $tenantA->id)
            ->getJson('/api/tasks');

        $response->assertStatus(200);

        // Assert only Tenant A's task is returned
        $response->assertJsonCount(1, 'data');
        $response->assertJsonFragment(['title' => 'Tenant A Task']);
        $response->assertJsonMissing(['title' => 'Tenant B Task']);
    }

    /**
     * Test that Tenant A cannot access Tenant B task by ID.
     */
    public function test_tenant_a_cannot_access_tenant_b_task_by_id(): void
    {
        $tenantA = Tenant::factory()->create();
        $userA = User::factory()->for($tenantA)->admin()->create();

        $tenantB = Tenant::factory()->create();
        $userB = User::factory()->for($tenantB)->admin()->create();
        $taskB = Task::factory()->create([
            'tenant_id' => $tenantB->id,
            'creator_id' => $userB->id,
        ]);

        $this->actingAs($userA);

        // Try to access Tenant B's task from Tenant A context
        $response = $this->withHeader('X-Tenant-ID', $tenantA->id)
            ->getJson("/api/tasks/{$taskB->id}");

        // Should return 404 because global scope filters it out
        $response->assertStatus(404);
    }

    /**
     * Test that Tenant A cannot assign task to Tenant B user.
     */
    public function test_cannot_assign_task_to_user_from_different_tenant(): void
    {
        $tenantA = Tenant::factory()->create();
        $userA = User::factory()->for($tenantA)->admin()->create();
        $taskA = Task::factory()->create([
            'tenant_id' => $tenantA->id,
            'creator_id' => $userA->id,
        ]);

        $tenantB = Tenant::factory()->create();
        $userB = User::factory()->for($tenantB)->member()->create();

        $this->actingAs($userA);

        // Try to assign task to user from different tenant
        $response = $this->withHeader('X-Tenant-ID', $tenantA->id)
            ->postJson("/api/tasks", [
                'title' => 'Cross-tenant task',
                'assigned_user_id' => $userB->id,
            ]);

        // Should fail validation - user doesn't exist in Tenant A
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['assigned_user_id']);
    }

    /**
     * Test that login requires correct tenant context.
     */
    public function test_login_requires_correct_tenant_context(): void
    {
        $tenantA = Tenant::factory()->create();
        $userA = User::factory()->for($tenantA)->create([
            'email' => 'user@tenanta.com',
            'password' => bcrypt('password123'),
        ]);

        $tenantB = Tenant::factory()->create();

        // Try to login with Tenant A credentials but Tenant B context
        $response = $this->withHeader('X-Tenant-ID', $tenantB->id)
            ->postJson('/api/auth/login', [
                'email' => 'user@tenanta.com',
                'password' => 'password123',
            ]);

        // Should fail because user doesn't exist in Tenant B
        $response->assertStatus(422);
    }
}