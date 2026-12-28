<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    /**
     * The valid attention filter values.
     *
     * @var list<string>
     */
    private const ATTENTION_FILTERS = [
        'broken-reporting',
        'suspected-duplicates',
        'retirement',
        'regularize',
        'incomplete-data',
    ];

    /**
     * Display the employees page.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $department = trim((string) $request->string('department'));

        $status = trim((string) $request->string('status'));
        $status = in_array($status, Employee::STATUSES, true) ? $status : null;

        $includeInactive = $request->boolean('include_inactive');

        $attention = trim((string) $request->string('attention'));
        $attention = in_array($attention, self::ATTENTION_FILTERS, true) ? $attention : null;

        $view = trim((string) $request->string('view'));
        $view = $view === 'new-hires' ? 'new-hires' : 'employees';

        $sort = trim((string) $request->string('sort'));
        $sort = in_array($sort, ['name', 'hire_date'], true) ? $sort : 'name';

        $direction = strtolower(trim((string) $request->string('direction')));
        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = $sort === 'hire_date' ? 'desc' : 'asc';
        }

        $duplicateIds = $this->duplicateEmployeeIds($this->workforceQuery($includeInactive));
        $attentionCounts = $this->attentionCounts($includeInactive, $duplicateIds);

        $employeesQuery = Employee::query()
            ->with(['supervisor:id,name,position,status']);

        if ($status !== null) {
            $employeesQuery->where('status', $status);
        } elseif (! $includeInactive) {
            $employeesQuery->where('status', '!=', 'inactive');
        }

        if ($search !== '') {
            $like = '%'.mb_strtolower($search).'%';

            $employeesQuery->where(function (Builder $query) use ($like) {
                foreach (['name', 'employee_code', 'email', 'phone', 'position', 'department'] as $column) {
                    $query->orWhereRaw("LOWER({$column}) LIKE ?", [$like]);
                }
            });
        }

        if ($department !== '') {
            $employeesQuery->where('department', $department);
        }

        if ($attention !== null) {
            if ($attention === 'suspected-duplicates') {
                if ($duplicateIds === []) {
                    $employeesQuery->whereRaw('1 = 0');
                } else {
                    $employeesQuery->whereIn('employees.id', $duplicateIds);
                }
            } else {
                $this->applyAttentionFilter($employeesQuery, $attention);
            }
        }

        if ($view === 'new-hires') {
            $employeesQuery->whereNotNull('hire_date')
                ->whereDate('hire_date', '>=', Carbon::today()->subDays(30)->toDateString())
                ->whereDate('hire_date', '<=', Carbon::today()->toDateString());
        }

        $employeesQuery->orderBy($sort, $direction)->orderBy('id');

        $employees = $employeesQuery
            ->get()
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'name' => $employee->name,
                'email' => $employee->email,
                'phone' => $employee->phone,
                'position' => $employee->position,
                'department' => $employee->department,
                'employment_type' => $employee->employment_type,
                'engagement_type' => $employee->engagement_type,
                'status' => $employee->status,
                'employee_code' => $employee->employee_code,
                'birth_date' => $employee->birth_date?->format('Y-m-d'),
                'supervisor_id' => $employee->supervisor_id,
                'supervisor' => $employee->supervisor ? [
                    'id' => $employee->supervisor->id,
                    'name' => $employee->supervisor->name,
                    'position' => $employee->supervisor->position,
                    'status' => $employee->supervisor->status,
                ] : null,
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

        $supervisorOptions = Employee::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'name' => $employee->name,
            ])
            ->values()
            ->all();

        return Inertia::render('employees/index', [
            'employees' => $employees,
            'departments' => $departments,
            'employmentTypes' => Employee::EMPLOYMENT_TYPES,
            'engagementTypes' => Employee::ENGAGEMENT_TYPES,
            'statuses' => Employee::STATUSES,
            'filters' => [
                'search' => $search,
                'department' => $department,
                'status' => $status ?? '',
                'includeInactive' => $includeInactive,
                'attention' => $attention,
                'view' => $view,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'attention' => $attentionCounts,
            'workforce' => [
                'active' => Employee::query()->whereIn('status', ['active', 'on_leave'])->count(),
                'total' => Employee::query()->count(),
            ],
            'supervisorOptions' => $supervisorOptions,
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

    /**
     * Build the workforce query respecting only the include-inactive rule.
     *
     * @return Builder<Employee>
     */
    private function workforceQuery(bool $includeInactive): Builder
    {
        return Employee::query()
            ->when(! $includeInactive, fn (Builder $query) => $query->where('status', '!=', 'inactive'));
    }

    /**
     * Build the attention summary counts.
     *
     * @param  array<int, int>  $duplicateIds
     * @return array{
     *     total: int,
     *     brokenReporting: int,
     *     suspectedDuplicates: int,
     *     retirement: int,
     *     regularize: int,
     *     incompleteData: int
     * }
     */
    private function attentionCounts(bool $includeInactive, array $duplicateIds): array
    {
        $brokenReporting = $this->applyAttentionFilter(
            $this->workforceQuery($includeInactive),
            'broken-reporting',
        )->count();

        $retirement = $this->applyAttentionFilter(
            $this->workforceQuery($includeInactive),
            'retirement',
        )->count();

        $regularize = $this->applyAttentionFilter(
            $this->workforceQuery($includeInactive),
            'regularize',
        )->count();

        $incompleteData = $this->applyAttentionFilter(
            $this->workforceQuery($includeInactive),
            'incomplete-data',
        )->count();

        $suspectedDuplicates = count($duplicateIds);

        return [
            'total' => $brokenReporting + $suspectedDuplicates + $retirement + $regularize + $incompleteData,
            'brokenReporting' => $brokenReporting,
            'suspectedDuplicates' => $suspectedDuplicates,
            'retirement' => $retirement,
            'regularize' => $regularize,
            'incompleteData' => $incompleteData,
        ];
    }

    /**
     * Apply an attention filter to the given query.
     *
     * @param  Builder<Employee>  $query
     * @return Builder<Employee>
     */
    private function applyAttentionFilter(Builder $query, string $attention): Builder
    {
        return match ($attention) {
            'broken-reporting' => $query->where(function (Builder $query) {
                $query->whereNull('employees.supervisor_id')
                    ->orWhereColumn('employees.supervisor_id', 'employees.id')
                    ->orWhereIn('employees.supervisor_id', function ($subquery) {
                        $subquery->select('id')
                            ->from('employees')
                            ->where('status', 'inactive');
                    });
            }),
            'retirement' => $query
                ->whereNotNull('birth_date')
                ->whereDate('birth_date', '<=', Carbon::today()->subYears(59)->toDateString()),
            'regularize' => $query
                ->where('employment_type', 'contract')
                ->whereNotNull('hire_date')
                ->whereDate('hire_date', '<=', Carbon::today()->addDays(30)->subMonthsNoOverflow(6)->toDateString()),
            'incomplete-data' => $query->where(function (Builder $query) {
                $query->whereNull('department')
                    ->orWhereRaw("TRIM(department) = ''")
                    ->orWhereNull('position')
                    ->orWhereRaw("TRIM(position) = ''")
                    ->orWhereNull('employment_type')
                    ->orWhereRaw("TRIM(employment_type) = ''");
            }),
            default => $query,
        };
    }

    /**
     * Get the distinct employee IDs that belong to a suspected duplicate group.
     *
     * @param  Builder<Employee>  $base
     * @return array<int, int>
     */
    private function duplicateEmployeeIds(Builder $base): array
    {
        $ids = collect();

        $nameBirthGroups = (clone $base)->toBase()
            ->whereNotNull('birth_date')
            ->selectRaw('LOWER(name) as name_key, birth_date as birth_key')
            ->groupByRaw('LOWER(name), birth_date')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($nameBirthGroups->isNotEmpty()) {
            $matching = (clone $base)->where(function (Builder $query) use ($nameBirthGroups) {
                foreach ($nameBirthGroups as $group) {
                    /** @var array{name_key: string, birth_key: string} $row */
                    $row = (array) $group;

                    $query->orWhere(function (Builder $query) use ($row) {
                        $query->whereRaw('LOWER(name) = ?', [$row['name_key']])
                            ->whereDate('birth_date', $row['birth_key']);
                    });
                }
            });

            $ids = $ids->merge($matching->pluck('id'));
        }

        $phoneGroups = (clone $base)->toBase()
            ->whereNotNull('phone')
            ->whereRaw("TRIM(phone) <> ''")
            ->select('phone')
            ->groupBy('phone')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('phone');

        if ($phoneGroups->isNotEmpty()) {
            $ids = $ids->merge(
                (clone $base)->whereIn('phone', $phoneGroups)->pluck('id')
            );
        }

        /** @var Collection<int, mixed> $ids */
        return $ids
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
