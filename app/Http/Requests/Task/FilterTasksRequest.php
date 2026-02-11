<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskStatus;
use App\Services\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterTasksRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();

        return [
            'status' => ['sometimes', 'string', Rule::in(TaskStatus::values())],
            'assigned_user_id' => [
                'nullable',
                'exists:users,id',
                Rule::exists('users', 'id')->where(function ($query) {
                    return $query->where('tenant_id', app(\App\Services\TenantContext::class)->getTenant()->id);
                }),
            ],
            'due_date_start' => ['sometimes', 'date'],
            'due_date_end' => ['sometimes', 'date', 'after_or_equal:due_date_start'],
        ];
    }
}