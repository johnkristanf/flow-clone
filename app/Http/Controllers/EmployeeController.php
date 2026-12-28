<?php

namespace App\Http\Controllers;

use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Services\EmployeeDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeDirectory $directory) {}

    /**
     * Display the employees directory.
     */
    public function index(Request $request): Response
    {
        $status = $this->stringQuery($request, 'status');
        $status = in_array($status, Employee::statuses(), true) ? $status : null;

        $includeInactive = $this->booleanQuery($request, 'include_inactive');

        $department = $this->stringQuery($request, 'department');
        $departments = $this->directory->departments();
        $department = $department !== null && in_array($department, $departments, true)
            ? $department
            : null;

        $attention = $this->directory->normalizeAttention(
            $this->stringQuery($request, 'attention'),
        );

        $view = $this->stringQuery($request, 'view');
        $view = in_array($view, ['employees', 'new-hires'], true) ? $view : 'employees';

        $sort = $this->stringQuery($request, 'sort');
        $sort = match ($sort) {
            'date_hired', 'hire_date' => 'date_hired',
            'name' => 'name',
            default => 'name',
        };

        $defaultDirection = $sort === 'date_hired' ? 'desc' : 'asc';
        $directionValue = $this->stringQuery($request, 'direction');
        $direction = $directionValue === 'asc' || $directionValue === 'desc'
            ? $directionValue
            : $defaultDirection;

        $search = trim($this->stringQuery($request, 'search') ?? '');

        $query = $this->directory->tableQuery($status, $includeInactive)
            ->with('supervisor:id,name,position');

        $this->directory->applySearch($query, $search);

        if ($department !== null) {
            $query->where('employees.department', $department);
        }

        if ($view === 'new-hires') {
            $query->whereNotNull('employees.hire_date')
                ->whereDate('employees.hire_date', '>=', Carbon::today()->subDays(30)->toDateString())
                ->whereDate('employees.hire_date', '<=', Carbon::today()->toDateString());
        }

        if ($attention !== null) {
            $this->directory->applyAttention($query, $attention, $includeInactive);
        }

        $this->applySorting($query, $sort, $direction);

        $employees = $query->get();

        $attentionCounts = $this->directory->attentionCounts($includeInactive);
        $activeWorkforceCount = $this->directory->activeWorkforceCount();
        $totalEmployeeCount = $this->directory->totalEmployeeCount();

        return Inertia::render('employees/index', [
            'employees' => EmployeeResource::collection($employees)->resolve($request),
            'filters' => [
                'search' => $search,
                'department' => $department,
                'status' => $status,
                'include_inactive' => $includeInactive,
                'attention' => $attention,
                'view' => $view,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'attentionCounts' => $attentionCounts['counts'],
            'attentionTotal' => $attentionCounts['total'],
            'workforceCounts' => [
                'visible' => $employees->count(),
                'active_workforce' => $activeWorkforceCount,
                'total' => $totalEmployeeCount,
            ],
            'filterOptions' => [
                'departments' => $departments,
                'statuses' => [
                    ['value' => Employee::STATUS_ACTIVE, 'label' => 'Active'],
                    ['value' => Employee::STATUS_ON_LEAVE, 'label' => 'On leave'],
                    ['value' => Employee::STATUS_INACTIVE, 'label' => 'Inactive'],
                ],
            ],
        ]);
    }

    /**
     * @param  Builder<Employee>  $query
     * @param  'asc'|'desc'  $direction
     */
    private function applySorting(Builder $query, string $sort, string $direction): void
    {
        if ($sort === 'date_hired') {
            $query->orderBy('employees.hire_date', $direction)
                ->orderBy('employees.name')
                ->orderBy('employees.id');

            return;
        }

        $query->orderByRaw(
            $direction === 'asc'
                ? 'LOWER(employees.name) ASC'
                : 'LOWER(employees.name) DESC'
        )->orderBy('employees.id');
    }

    private function stringQuery(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) ? $value : null;
    }

    private function booleanQuery(Request $request, string $key): bool
    {
        $value = $request->query($key);

        if ($value === null || is_array($value)) {
            return false;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
    }
}
