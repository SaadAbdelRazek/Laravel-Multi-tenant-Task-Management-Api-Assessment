<?php

namespace App\Actions\Tenant;

use App\Models\Tenant;

class CreateTenant
{
    /**
     * Execute the action to create a new tenant.
     */
    public function execute(string $name, string $subdomain): Tenant
    {
        return Tenant::create([
            'name' => $name,
            'subdomain' => $subdomain,
        ]);
    }
}