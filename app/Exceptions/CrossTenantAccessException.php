<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class CrossTenantAccessException extends Exception
{
    /**
     * Render the exception as an HTTP response.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => 'Cross-tenant access denied.',
            'error' => 'cross_tenant_access_forbidden'
        ], 403);
    }
}