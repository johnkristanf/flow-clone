<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $employee_code
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $department
 * @property string|null $position
 * @property string $engagement_type
 * @property string|null $employment_type
 * @property Carbon|null $hire_date
 * @property Carbon|null $birth_date
 * @property string $status
 * @property int|null $supervisor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Employee|null $supervisor
 * @property-read Collection<int, Employee> $subordinates
 */
#[Fillable([
    'name',
    'employee_code',
    'email',
    'phone',
    'department',
    'position',
    'engagement_type',
    'employment_type',
    'hire_date',
    'birth_date',
    'status',
    'supervisor_id',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    public const ENGAGEMENT_DIRECT_HIRE = 'direct_hire';

    public const ENGAGEMENT_AGENCY = 'agency';

    public const EMPLOYMENT_FULL_TIME = 'full_time';

    public const EMPLOYMENT_CONTRACT = 'contract';

    public const EMPLOYMENT_PART_TIME = 'part_time';

    public const EMPLOYMENT_INTERN = 'intern';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ON_LEAVE = 'on_leave';

    public const STATUS_INACTIVE = 'inactive';

    /**
     * @return list<string>
     */
    public static function engagementTypes(): array
    {
        return [
            self::ENGAGEMENT_DIRECT_HIRE,
            self::ENGAGEMENT_AGENCY,
        ];
    }

    /**
     * @return list<string>
     */
    public static function employmentTypes(): array
    {
        return [
            self::EMPLOYMENT_FULL_TIME,
            self::EMPLOYMENT_CONTRACT,
            self::EMPLOYMENT_PART_TIME,
            self::EMPLOYMENT_INTERN,
        ];
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_ACTIVE,
            self::STATUS_ON_LEAVE,
            self::STATUS_INACTIVE,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function employmentTypeLabels(): array
    {
        return [
            self::EMPLOYMENT_FULL_TIME => 'Regular',
            self::EMPLOYMENT_CONTRACT => 'Contractual',
            self::EMPLOYMENT_PART_TIME => 'Part-time',
            self::EMPLOYMENT_INTERN => 'Intern',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function engagementTypeLabels(): array
    {
        return [
            self::ENGAGEMENT_DIRECT_HIRE => 'Direct Hire',
            self::ENGAGEMENT_AGENCY => 'Agency',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_id');
    }

    /**
     * @return HasMany<Employee, $this>
     */
    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'supervisor_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'birth_date' => 'date',
        ];
    }
}
