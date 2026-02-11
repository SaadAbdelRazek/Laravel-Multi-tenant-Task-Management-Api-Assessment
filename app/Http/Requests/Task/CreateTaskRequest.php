<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskStatus;
use App\Services\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Task::class);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
{
    $currentTenantId = app(TenantContext::class)->getTenant()->id;

    return [
        'title' => ['required', 'string', 'max:255'],
        'description' => ['nullable', 'string'],
        'status' => ['sometimes', 'string', Rule::in(TaskStatus::values())],
        'assigned_user_id' => [
            'nullable',
            Rule::exists('users', 'id')->where('tenant_id', $currentTenantId),
        ],
        'due_date' => ['nullable', 'date', 'after_or_equal:today'],
    ];
}

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'assigned_user_id.exists' => 'The selected user does not exist in your organization.',
            'due_date.after_or_equal' => 'The due date must be today or a future date.',
        ];
    }
}
