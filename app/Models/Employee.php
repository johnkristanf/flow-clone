<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $position
 * @property string $department
 * @property string $employment_type
 * @property string $status
 * @property Carbon|null $hire_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'phone', 'position', 'department', 'employment_type', 'status', 'hire_date'])]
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
        ];
    }
}
