<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Gate checked via middleware/policy
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status'      => ['nullable', Rule::in(Task::STATUSES)],
            'due_date'    => ['nullable', 'date', 'after_or_equal:today'],
            'assigned_to' => [
                'nullable',
                'integer',
                // Must belong to the same tenant
                Rule::exists('users', 'id')->where('tenant_id', $this->user()->tenant_id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in'          => 'Status must be one of: ' . implode(', ', Task::STATUSES),
            'due_date.after_or_equal' => 'Due date cannot be in the past.',
            'assigned_to.exists' => 'Assignee must be a member of your organization.',
        ];
    }
}
