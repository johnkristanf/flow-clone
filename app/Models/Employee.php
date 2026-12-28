<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $position
 * @property string $department
 * @property string $employment_type
 * @property string $engagement_type
 * @property string $status
 * @property string|null $employee_code
 * @property int|null $supervisor_id
 * @property Carbon|null $birth_date
 * @property Carbon|null $hire_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Employee|null $supervisor
 */
#[Fillable([
    'name',
    'email',
    'phone',
    'position',
    'department',
    'employment_type',
    'engagement_type',
    'status',
    'employee_code',
    'supervisor_id',
    'birth_date',
    'hire_date',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    /**
     * The available employment types.
     *
     * @var list<string>
     */
    public const EMPLOYMENT_TYPES = ['full-time', 'part-time', 'contract', 'intern'];

    /**
     * The available engagement types.
     *
     * @var list<string>
     */
    public const ENGAGEMENT_TYPES = ['direct-hire', 'agency'];

    /**
     * The available employee statuses.
     *
     * @var list<string>
     */
    public const STATUSES = ['active', 'on_leave', 'inactive'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hire_date' => 'date:Y-m-d',
            'birth_date' => 'date:Y-m-d',
        ];
    }

    /**
     * Get the employee's supervisor.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }
}
