<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public function __construct(
        private TenantContext $tenantContext
    ) {}

    /**
     * Log an audit entry.
     */
    public function log(
        Model $auditable,
        AuditAction $action,
        ?array $oldValues = null,
        ?array $newValues = null
    ): AuditLog {
        return AuditLog::create([
            'tenant_id' => $this->tenantContext->id(),
            'user_id' => Auth::id(),
            'auditable_type' => get_class($auditable),
            'auditable_id' => $auditable->id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Log a failed authorization attempt.
     */
    public function logFailedAuthorization(
        Model $auditable,
        string $attemptedAction
    ): AuditLog {
        return AuditLog::create([
            'tenant_id' => $this->tenantContext->id(),
            'user_id' => Auth::id(),
            'auditable_type' => get_class($auditable),
            'auditable_id' => $auditable->id,
            'action' => AuditAction::FAILED_AUTHORIZATION,
            'new_values' => ['attempted_action' => $attemptedAction],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}