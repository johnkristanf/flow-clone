<?php

namespace App\Http\Requests\Employee;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Employee|null $employee */
        $employee = $this->route('employee');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(Employee::class, 'email')->ignore($employee)],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', 'max:255'],
            'employment_type' => ['required', 'string', Rule::in(Employee::EMPLOYMENT_TYPES)],
            'engagement_type' => ['required', 'string', Rule::in(Employee::ENGAGEMENT_TYPES)],
            'status' => ['required', 'string', Rule::in(Employee::STATUSES)],
            'employee_code' => ['nullable', 'string', 'max:255', Rule::unique(Employee::class, 'employee_code')->ignore($employee)],
            'supervisor_id' => [
                'nullable',
                'integer',
                Rule::exists(Employee::class, 'id'),
                Rule::notIn($employee ? [$employee->id] : []),
            ],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'hire_date' => ['nullable', 'date'],
        ];
    }
}
