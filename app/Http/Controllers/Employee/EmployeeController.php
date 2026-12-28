<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    /**
     * Display the employees page.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $department = trim((string) $request->string('department'));
        $status = trim((string) $request->string('status'));

        $employees = Employee::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('position', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%");
                });
            })
            ->when($department !== '', fn (Builder $query) => $query->where('department', $department))
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->orderBy('name')
            ->get()
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'name' => $employee->name,
                'email' => $employee->email,
                'phone' => $employee->phone,
                'position' => $employee->position,
                'department' => $employee->department,
                'employment_type' => $employee->employment_type,
                'status' => $employee->status,
                'hire_date' => $employee->hire_date?->format('Y-m-d'),
                'created_at' => $employee->created_at?->toISOString(),
            ])
            ->values()
            ->all();

        $departments = Employee::query()
            ->distinct()
            ->orderBy('department')
            ->pluck('department')
            ->values()
            ->all();

        return Inertia::render('employees/index', [
            'employees' => $employees,
            'departments' => $departments,
            'employmentTypes' => Employee::EMPLOYMENT_TYPES,
            'statuses' => Employee::STATUSES,
            'filters' => [
                'search' => $search,
                'department' => $department,
                'status' => $status,
            ],
            'stats' => [
                'total' => Employee::query()->count(),
                'active' => Employee::query()->where('status', 'active')->count(),
                'onLeave' => Employee::query()->where('status', 'on_leave')->count(),
                'departments' => Employee::query()->distinct()->count('department'),
            ],
        ]);
    }

    /**
     * Store a newly created employee.
     */
    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        Employee::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee added.')]);

        return to_route('employees.index');
    }

    /**
     * Update the specified employee.
     */
    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $employee->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee updated.')]);

        return to_route('employees.index');
    }

    /**
     * Remove the specified employee.
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee removed.')]);

        return to_route('employees.index');
    }
}
