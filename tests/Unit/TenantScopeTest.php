<?php

namespace Tests\Unit;

use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    /**
     * Test that global scope filters queries by tenant.
     */
    public function test_global_scope_filters_queries_by_tenant(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        app(TenantContext::class)->setTenant($tenantA);
        $userA = User::factory()->for($tenantA)->create();
        Task::factory()->create(['tenant_id' => $tenantA->id, 'creator_id' => $userA->id]);

        app(TenantContext::class)->setTenant($tenantB);
        $userB = User::factory()->for($tenantB)->create();
        Task::factory()->create(['tenant_id' => $tenantB->id, 'creator_id' => $userB->id]);

        app(TenantContext::class)->setTenant($tenantA);

        $tasks = Task::all();

        $this->assertCount(1, $tasks);
        $this->assertEquals($tenantA->id, $tasks->first()->tenant_id);
    }

    /**
     * Test that queries without tenant context don't apply scope.
     */
    public function test_queries_without_tenant_context_dont_apply_scope(): void
    {
        app(TenantContext::class)->clear();

        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $userA = User::factory()->for($tenantA)->create();
        $userB = User::factory()->for($tenantB)->create();

        Task::factory()->create(['tenant_id' => $tenantA->id, 'creator_id' => $userA->id]);
        Task::factory()->create(['tenant_id' => $tenantB->id, 'creator_id' => $userB->id]);

        app(TenantContext::class)->clear();

        $tasks = Task::all();

        $this->assertCount(2, $tasks);
    }
}