<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\CreateTenantRequest;
use App\Http\Resources\TenantResource;
use App\Http\Resources\UserResource;
use App\Services\TenantService;
use Illuminate\Http\JsonResponse;

class TenantController extends Controller
{
    public function __construct(
        private TenantService $tenantService
    ) {}

    /**
     * Register a new tenant with an admin user.
     */
    public function store(CreateTenantRequest $request): JsonResponse
    {
        $result = $this->tenantService->registerTenant(
            name: $request->input('name'),
            subdomain: $request->input('subdomain'),
            adminEmail: $request->input('admin_email'),
            adminPassword: $request->input('admin_password')
        );

        return response()->json([
            'message' => 'Tenant registered successfully.',
            'data' => [
                'tenant' => new TenantResource($result['tenant']),
                'admin' => new UserResource($result['admin']),
            ]
        ], 201);
    }
}