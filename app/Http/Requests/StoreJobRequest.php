<?php

namespace App\Http\Requests;

use App\Enums\JobPriority;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class StoreJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Job::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['sometimes', Rule::in(JobPriority::values())],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
            'assigned_to' => ['nullable', 'integer', $this->technicianRule()],
        ];
    }

    /** Only users with the technician role can be given a job. */
    private function technicianRule(): Exists
    {
        return Rule::exists('users', 'id')->where('role', UserRole::Technician->value);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'assigned_to.exists' => 'The assigned user must be an existing technician.',
            'scheduled_at.after' => 'A job can only be scheduled in the future.',
        ];
    }
}
