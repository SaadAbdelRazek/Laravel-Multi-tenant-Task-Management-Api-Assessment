<?php

namespace App\Actions\User;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Hash;

class CreateUser
{
    public function __construct(
        private TenantContext $tenantContext
    ) {}

    /**
     * Execute the action to create a new user within the tenant context.
     */
    public function execute(
        string $name,
        string $email,
        string $password,
        UserRole $role = UserRole::MEMBER
    ): User {
        return User::create([
            'tenant_id' => $this->tenantContext->id(),
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role,
        ]);
    }
}