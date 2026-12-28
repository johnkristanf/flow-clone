<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

class EmployeeDirectory
{
    public const ATTENTION_BROKEN_REPORTING_LINE = 'broken_reporting';

    public const ATTENTION_SUSPECTED_DUPLICATES = 'duplicates';

    public const ATTENTION_RETIREMENT = 'retirement';

    public const ATTENTION_REGULARIZE = 'regularize';

    public const ATTENTION_INCOMPLETE_EMPLOYMENT_DATA = 'incomplete';

    /**
     * @var list<string>
     */
    public const ATTENTION_KEYS = [
        self::ATTENTION_BROKEN_REPORTING_LINE,
        self::ATTENTION_SUSPECTED_DUPLICATES,
        self::ATTENTION_RETIREMENT,
        self::ATTENTION_REGULARIZE,
        self::ATTENTION_INCOMPLETE_EMPLOYMENT_DATA,
    ];

    /**
     * Normalize legacy or descriptive attention keys to canonical keys.
     */
    public function normalizeAttention(?string $attention): ?string
    {
        return match ($attention) {
            'broken_reporting', 'broken_reporting_line' => self::ATTENTION_BROKEN_REPORTING_LINE,
            'duplicates', 'suspected_duplicates' => self::ATTENTION_SUSPECTED_DUPLICATES,
            'retirement' => self::ATTENTION_RETIREMENT,
            'regularize' => self::ATTENTION_REGULARIZE,
            'incomplete', 'incomplete_employment_data' => self::ATTENTION_INCOMPLETE_EMPLOYMENT_DATA,
            default => null,
        };
    }

    /**
     * Build the directory query with default visibility and optional explicit status.
     *
     * @return Builder<Employee>
     */
    public function tableQuery(?string $status, bool $includeInactive): Builder
    {
        $query = Employee::query();

        if ($status !== null) {
            $query->where('employees.status', $status);
        } elseif (! $includeInactive) {
            $query->where('employees.status', '!=', Employee::STATUS_INACTIVE);
        }

        return $query;
    }

    /**
     * @return Builder<Employee>
     */
    private function workforceQuery(bool $includeInactive): Builder
    {
        $query = Employee::query();

        if (! $includeInactive) {
            $query->where('employees.status', '!=', Employee::STATUS_INACTIVE);
        }

        return $query;
    }

    /**
     * Apply a case-insensitive substring search across supported fields.
     *
     * @param  Builder<Employee>  $query
     */
    public function applySearch(Builder $query, string $search): void
    {
        $term = trim($search);

        if ($term === '') {
            return;
        }

        $escaped = str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            mb_strtolower($term),
        );
        $pattern = '%'.$escaped.'%';

        $query->where(function (Builder $query) use ($pattern): void {
            foreach (['name', 'employee_code', 'email', 'phone', 'position', 'department'] as $column) {
                $query->orWhereRaw(
                    "LOWER(COALESCE(employees.{$column}, '')) LIKE ? ESCAPE '\\'",
                    [$pattern],
                );
            }
        });
    }

    /**
     * @param  Builder<Employee>  $query
     */
    public function applyAttention(Builder $query, string $attention, bool $includeInactive): void
    {
        match ($attention) {
            self::ATTENTION_BROKEN_REPORTING_LINE => $this->applyBrokenReportingLine($query),
            self::ATTENTION_SUSPECTED_DUPLICATES => $this->applySuspectedDuplicates($query, $includeInactive),
            self::ATTENTION_RETIREMENT => $this->applyRetirement($query),
            self::ATTENTION_REGULARIZE => $this->applyRegularize($query),
            self::ATTENTION_INCOMPLETE_EMPLOYMENT_DATA => $this->applyIncompleteEmploymentData($query),
            default => null,
        };
    }

    /**
     * @param  Builder<Employee>  $query
     */
    private function applyBrokenReportingLine(Builder $query): void
    {
        $query->whereNotExists(function (QueryBuilder $subquery): void {
            $subquery->selectRaw('1')
                ->from('employees as supervisors')
                ->whereColumn('supervisors.id', 'employees.supervisor_id')
                ->whereColumn('supervisors.id', '!=', 'employees.id')
                ->where('supervisors.status', '!=', Employee::STATUS_INACTIVE);
        });
    }

    /**
     * @param  Builder<Employee>  $query
     */
    private function applySuspectedDuplicates(Builder $query, bool $includeInactive): void
    {
        $query->where(function (Builder $query) use ($includeInactive): void {
            $query->where(function (Builder $query) use ($includeInactive): void {
                $query->whereNotNull('employees.birth_date')
                    ->whereExists(function (QueryBuilder $subquery) use ($includeInactive): void {
                        $subquery->selectRaw('1')
                            ->from('employees as duplicates')
                            ->whereColumn('duplicates.id', '!=', 'employees.id')
                            ->whereColumn('duplicates.birth_date', 'employees.birth_date')
                            ->whereRaw('LOWER(TRIM(duplicates.name)) = LOWER(TRIM(employees.name))');

                        if (! $includeInactive) {
                            $subquery->where('duplicates.status', '!=', Employee::STATUS_INACTIVE);
                        }
                    });
            })->orWhere(function (Builder $query) use ($includeInactive): void {
                $query->whereNotNull('employees.phone')
                    ->whereRaw("TRIM(employees.phone) != ''")
                    ->whereExists(function (QueryBuilder $subquery) use ($includeInactive): void {
                        $subquery->selectRaw('1')
                            ->from('employees as duplicates')
                            ->whereColumn('duplicates.id', '!=', 'employees.id')
                            ->whereRaw('TRIM(duplicates.phone) = TRIM(employees.phone)')
                            ->whereRaw("TRIM(duplicates.phone) != ''");

                        if (! $includeInactive) {
                            $subquery->where('duplicates.status', '!=', Employee::STATUS_INACTIVE);
                        }
                    });
            });
        });
    }

    /**
     * @param  Builder<Employee>  $query
     */
    private function applyRetirement(Builder $query): void
    {
        $query->whereNotNull('employees.birth_date')
            ->whereDate('employees.birth_date', '<=', Carbon::today()->subYears(59)->toDateString());
    }

    /**
     * @param  Builder<Employee>  $query
     */
    private function applyRegularize(Builder $query): void
    {
        $deadline = Carbon::today()->addDays(30);

        $employeeIds = Employee::query()
            ->where('employment_type', Employee::EMPLOYMENT_CONTRACT)
            ->whereNotNull('hire_date')
            ->get(['id', 'hire_date'])
            ->filter(function (Employee $employee) use ($deadline): bool {
                $hireDate = $employee->hire_date;

                return $hireDate !== null && $hireDate->copy()->addMonths(6)->lte($deadline);
            })
            ->pluck('id')
            ->all();

        $query->whereIn('employees.id', $employeeIds);
    }

    /**
     * @param  Builder<Employee>  $query
     */
    private function applyIncompleteEmploymentData(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where(function (Builder $query): void {
                $query->whereNull('employees.department')
                    ->orWhereRaw("TRIM(employees.department) = ''");
            })->orWhere(function (Builder $query): void {
                $query->whereNull('employees.position')
                    ->orWhereRaw("TRIM(employees.position) = ''");
            })->orWhere(function (Builder $query): void {
                $query->whereNull('employees.employment_type')
                    ->orWhereRaw("TRIM(employees.employment_type) = ''");
            });
        });
    }

    /**
     * @return array{counts: array<string, int>, total: int}
     */
    public function attentionCounts(bool $includeInactive): array
    {
        $counts = [];

        foreach (self::ATTENTION_KEYS as $key) {
            $query = $this->workforceQuery($includeInactive);
            $this->applyAttention($query, $key, $includeInactive);
            $counts[$key] = (int) $query->count();
        }

        return [
            'counts' => $counts,
            'total' => array_sum($counts),
        ];
    }

    public function activeWorkforceCount(): int
    {
        return Employee::query()
            ->whereIn('status', [Employee::STATUS_ACTIVE, Employee::STATUS_ON_LEAVE])
            ->count();
    }

    public function totalEmployeeCount(): int
    {
        return Employee::query()->count();
    }

    /**
     * @return list<string>
     */
    public function departments(): array
    {
        return array_values(
            Employee::query()
                ->whereNotNull('department')
                ->pluck('department')
                ->map(fn (?string $department): string => trim((string) $department))
                ->filter(fn (string $department): bool => $department !== '')
                ->unique()
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all()
        );
    }
}
