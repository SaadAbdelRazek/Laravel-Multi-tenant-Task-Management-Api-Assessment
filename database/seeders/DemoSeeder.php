<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Scopes\TenantScope;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Disable model events (observers) during seeding
        User::unsetEventDispatcher();
        Task::unsetEventDispatcher();

        // Create Tenant A
        $tenantA = Tenant::create([
            'name' => 'Acme Corporation',
            'subdomain' => 'acme',
        ]);

        $adminA = User::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantA->id,
            'name' => 'John Admin',
            'email' => 'admin@acme.com',
            'password' => bcrypt('password'),
            'role' => UserRole::ADMIN,
        ]);

        $memberA1 = User::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantA->id,
            'name' => 'Alice Member',
            'email' => 'alice@acme.com',
            'password' => bcrypt('password'),
            'role' => UserRole::MEMBER,
        ]);

        $memberA2 = User::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantA->id,
            'name' => 'Bob Member',
            'email' => 'bob@acme.com',
            'password' => bcrypt('password'),
            'role' => UserRole::MEMBER,
        ]);

        // Create tasks for Tenant A
        Task::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantA->id,
            'title' => 'Design new landing page',
            'description' => 'Create wireframes and mockups for the new product landing page',
            'status' => TaskStatus::IN_PROGRESS,
            'creator_id' => $adminA->id,
            'assigned_user_id' => $memberA1->id,
            'due_date' => now()->addDays(7),
        ]);

        Task::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantA->id,
            'title' => 'Fix login bug',
            'description' => 'Users are unable to login with special characters in password',
            'status' => TaskStatus::PENDING,
            'creator_id' => $memberA1->id,
            'assigned_user_id' => $memberA2->id,
            'due_date' => now()->addDays(3),
        ]);

        Task::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantA->id,
            'title' => 'Update documentation',
            'description' => 'Add API documentation for new endpoints',
            'status' => TaskStatus::COMPLETED,
            'creator_id' => $memberA2->id,
            'assigned_user_id' => null,
            'due_date' => now()->subDays(2),
        ]);

        // Create Tenant B
        $tenantB = Tenant::create([
            'name' => 'TechStart Inc',
            'subdomain' => 'techstart',
        ]);

        $adminB = User::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Sarah Admin',
            'email' => 'admin@techstart.com',
            'password' => bcrypt('password'),
            'role' => UserRole::ADMIN,
        ]);

        $memberB = User::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Mike Member',
            'email' => 'mike@techstart.com',
            'password' => bcrypt('password'),
            'role' => UserRole::MEMBER,
        ]);

        // Create tasks for Tenant B
        Task::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantB->id,
            'title' => 'Prepare investor presentation',
            'description' => 'Create slide deck for Series A funding pitch',
            'status' => TaskStatus::PENDING,
            'creator_id' => $adminB->id,
            'assigned_user_id' => $memberB->id,
            'due_date' => now()->addDays(14),
        ]);

        Task::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantB->id,
            'title' => 'Conduct user interviews',
            'description' => 'Interview 10 potential customers for product validation',
            'status' => TaskStatus::IN_PROGRESS,
            'creator_id' => $memberB->id,
            'assigned_user_id' => $memberB->id,
            'due_date' => now()->addDays(10),
        ]);

        $this->command->info('Demo data seeded successfully!');
        $this->command->newLine();
        $this->command->info('Tenant A (Acme Corporation) - ID: ' . $tenantA->id);
        $this->command->info('  Admin: admin@acme.com / password');
        $this->command->info('  Members: alice@acme.com, bob@acme.com / password');
        $this->command->newLine();
        $this->command->info('Tenant B (TechStart Inc) - ID: ' . $tenantB->id);
        $this->command->info('  Admin: admin@techstart.com / password');
        $this->command->info('  Member: mike@techstart.com / password');
    }
}