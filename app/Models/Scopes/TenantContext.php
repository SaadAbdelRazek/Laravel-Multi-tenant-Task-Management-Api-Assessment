<?php

namespace App\Services;

use App\Exceptions\TenantNotFoundException;
use App\Models\Tenant;

class TenantContext
{
    private ?Tenant $tenant = null;

    /**
     * Set the current tenant.
     */
    public function setTenant(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    /**
     * Get the current tenant.
     *
     * @throws TenantNotFoundException
     */
    public function getTenant(): Tenant
    {
        if (!$this->tenant) {
            throw new TenantNotFoundException('No tenant context is set.');
        }

        return $this->tenant;
    }

    /**
     * Check if a tenant context is set.
     */
    public function hasTenant(): bool
    {
       return !is_null($this->tenant);
    }

    /**
     * Get the current tenant ID.
     *
     * @throws TenantNotFoundException
     */
    public function id(): int
    {
        return $this->tenant ? $this->tenant->id : null;
    }

    /**
     * Clear the current tenant context.
     */
    public function clear(): void
    {
        $this->tenant = null;
    }
}