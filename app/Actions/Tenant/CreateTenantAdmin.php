<?php

namespace App\Actions\Tenant;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CreateTenantAdmin
{
    /**
     * Execute the action to create an admin user for a tenant.
     */
    public function execute(
        Tenant $tenant,
        string $email,
        string $password
    ): User {
        return User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin',
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::ADMIN,
        ]);
    }
}