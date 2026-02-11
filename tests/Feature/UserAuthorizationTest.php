<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that admin can create users.
     */
    public function test_admin_can_create_users(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->for($tenant)->admin()->create();

        $this->actingAs($admin);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->postJson('/api/users', [
                'name' => 'New User',
                'email' => 'newuser@example.com',
                'password' => 'password123',
                'role' => 'member',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'tenant_id' => $tenant->id,
        ]);
    }

    /**
     * Test that member cannot create users.
     */
    public function test_member_cannot_create_users(): void
    {
        $tenant = Tenant::factory()->create();
        $member = User::factory()->for($tenant)->member()->create();

        $this->actingAs($member);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->postJson('/api/users', [
                'name' => 'New User',
                'email' => 'newuser@example.com',
                'password' => 'password123',
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test that admin can delete users within their tenant.
     */
    public function test_admin_can_delete_users_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->for($tenant)->admin()->create();
        $member = User::factory()->for($tenant)->member()->create();

        $this->actingAs($admin);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->deleteJson("/api/users/{$member->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('users', ['id' => $member->id]);
    }

    /**
     * Test that admin cannot delete users from another tenant.
     */
    public function test_admin_cannot_delete_users_from_other_tenant(): void
    {
        $tenantA = Tenant::factory()->create();
        $adminA = User::factory()->for($tenantA)->admin()->create();

        $tenantB = Tenant::factory()->create();
        $userB = User::factory()->for($tenantB)->member()->create();

        $this->actingAs($adminA);

        $response = $this->withHeader('X-Tenant-ID', $tenantA->id)
            ->deleteJson("/api/users/{$userB->id}");

        // Should return 404 because user is filtered by global scope
        $response->assertStatus(404);
    }

    /**
     * Test that member cannot delete users.
     */
    public function test_member_cannot_delete_users(): void
    {
        $tenant = Tenant::factory()->create();
        $member1 = User::factory()->for($tenant)->member()->create();
        $member2 = User::factory()->for($tenant)->member()->create();

        $this->actingAs($member1);

        $response = $this->withHeader('X-Tenant-ID', $tenant->id)
            ->deleteJson("/api/users/{$member2->id}");

        $response->assertStatus(403);
    }
}