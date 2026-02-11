<?php

namespace App\Http\Middleware;

use App\Exceptions\TenantNotFoundException;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantContext
{
    public function __construct(
        private TenantContext $tenantContext
    ) {}

    /**
     * Handle an incoming request.
     *
     * @throws TenantNotFoundException
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->tenantContext->hasTenant()) {
            throw new TenantNotFoundException();
        }

        return $next($request);
    }
}