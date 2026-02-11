<?php

namespace App\Services;

use App\Actions\Tenant\CreateTenant;
use App\Actions\Tenant\CreateTenantAdmin;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TenantService
{
    public function __construct(
        private CreateTenant $createTenant,
        private CreateTenantAdmin $createTenantAdmin,
        private TenantContext $tenantContext 
    ) {}

    /**
     * Register a new tenant with an admin user.
     */
    public function registerTenant(
        string $name,
        string $subdomain,
        string $adminEmail,
        string $adminPassword
    ): array {
        return DB::transaction(function () use ($name, $subdomain, $adminEmail, $adminPassword) {
            $tenant = $this->createTenant->execute($name, $subdomain);

            $this->tenantContext->setTenant($tenant);

            $admin = $this->createTenantAdmin->execute(
                $tenant,
                $adminEmail,
                $adminPassword
            );

            return [
                'tenant' => $tenant,
                'admin' => $admin,
            ];
        });
    }
}