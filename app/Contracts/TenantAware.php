<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

interface TenantAware
{
    /**
     * Get the tenant that owns the model.
     */
    public function tenant(): BelongsTo;
}