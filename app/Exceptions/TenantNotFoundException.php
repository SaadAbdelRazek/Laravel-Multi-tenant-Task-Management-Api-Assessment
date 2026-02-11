<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class TenantNotFoundException extends Exception
{
    /**
     * Render the exception as an HTTP response.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => 'Tenant context not found. Please provide a valid X-Tenant-ID header.',
            'error' => 'tenant_not_found'
        ], 400);
    }
}