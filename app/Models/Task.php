<?php

namespace App\Models;

use App\Contracts\TenantAware;
use App\Enums\TaskStatus;
use App\Models\Scopes\TenantScope;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'title',
        'description',
        'status',
        'creator_id',
        'assigned_user_id',
        'due_date',
    ];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'due_date' => 'date',
        ];
    }

    /**
     * Boot the model and apply global scope.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (Task $task) {
            $tenantContext = app(TenantContext::class);
            if ($tenantContext->hasTenant() && !$task->tenant_id) {
                $task->tenant_id = $tenantContext->id();
            }

            // Auto-set creator if not set
             if (!$task->creator_id && Auth::check()) {
                $task->creator_id = Auth::id();
            }
        });
    }

    /**
     * Get the tenant that owns the task.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the user who created the task.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Get the user assigned to this task.
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * Scope: Filter by status.
     */
    public function scopeByStatus($query, ?string $status)
    {
        if ($status) {
            return $query->where('status', $status);
        }

        return $query;
    }

    /**
     * Scope: Filter by assigned user.
     */
    public function scopeByAssignedUser($query, ?int $userId)
    {
        if ($userId) {
            return $query->where('assigned_user_id', $userId);
        }

        return $query;
    }

    /**
     * Scope: Filter by due date range.
     */
    public function scopeByDueDateRange($query, ?string $startDate, ?string $endDate)
    {
        if ($startDate) {
            $query->whereDate('due_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('due_date', '<=', $endDate);
        }

        return $query;
    }

    /**
     * Scope: Tasks visible to a specific user based on role.
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isAdmin()) {
            // Admins see all tasks in their tenant
            return $query;
        }

        // Members see only tasks they created or are assigned to
        return $query->where(function ($q) use ($user) {
            $q->where('creator_id', $user->id)
              ->orWhere('assigned_user_id', $user->id);
        });
    }
}