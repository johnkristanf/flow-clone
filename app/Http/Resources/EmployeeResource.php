<?php

namespace App\Http\Resources;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Employee
 */
class EmployeeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Employee $employee */
        $employee = $this->resource;

        return [
            'id' => $employee->id,
            'name' => $employee->name,
            'employee_code' => $employee->employee_code,
            'email' => $employee->email,
            'phone' => $employee->phone,
            'department' => $employee->department,
            'position' => $employee->position,
            'engagement_type' => $employee->engagement_type,
            'employment_type' => $employee->employment_type,
            'hire_date' => $employee->hire_date?->toDateString(),
            'birth_date' => $employee->birth_date?->toDateString(),
            'status' => $employee->status,
            'supervisor' => $employee->supervisor === null ? null : [
                'id' => $employee->supervisor->id,
                'name' => $employee->supervisor->name,
                'position' => $employee->supervisor->position,
            ],
        ];
    }
}
