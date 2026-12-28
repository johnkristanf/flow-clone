<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function makeEmployeeFixture(array $overrides = []): Employee
{
    return Employee::factory()->create(array_merge([
        'status' => 'active',
        'phone' => null,
        'birth_date' => null,
        'employment_type' => 'full-time',
        'engagement_type' => 'direct-hire',
        'hire_date' => null,
        'employee_code' => null,
        'supervisor_id' => null,
    ], $overrides));
}

function employeePayloadFixture(array $overrides = []): array
{
    return array_merge([
        'name' => 'Test Employee',
        'email' => 'test.employee@example.com',
        'phone' => null,
        'position' => 'Engineer',
        'department' => 'Engineering',
        'employment_type' => 'full-time',
        'engagement_type' => 'direct-hire',
        'status' => 'active',
        'employee_code' => null,
        'supervisor_id' => null,
        'birth_date' => null,
        'hire_date' => '2024-01-01',
    ], $overrides);
}

test('guests are redirected to the login page from the employees page', function () {
    $this->get(route('employees.index'))
        ->assertRedirect(route('login'));

    $this->post(route('employees.store'), [])
        ->assertRedirect(route('login'));
});

test('authenticated users can visit the employees page', function () {
    $user = User::factory()->create();
    $employees = collect([
        makeEmployeeFixture(['name' => 'Alice Anderson', 'status' => 'active']),
        makeEmployeeFixture(['name' => 'Bob Brown', 'status' => 'on_leave']),
        makeEmployeeFixture(['name' => 'Cara Clark', 'status' => 'inactive']),
    ]);

    $this->actingAs($user)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('employees/index')
            ->missing('stats')
            ->has('employees', 2)
            ->has('employees.0', fn (Assert $employee) => $employee
                ->where('id', $employees[0]->id)
                ->where('name', $employees[0]->name)
                ->where('email', $employees[0]->email)
                ->where('position', $employees[0]->position)
                ->where('department', $employees[0]->department)
                ->where('status', $employees[0]->status)
                ->where('employee_code', null)
                ->where('engagement_type', 'direct-hire')
                ->where('birth_date', null)
                ->where('supervisor_id', null)
                ->where('supervisor', null)
                ->etc()
            )
            ->has('attention', fn (Assert $attention) => $attention
                ->where('total', 2)
                ->where('brokenReporting', 2)
                ->where('suspectedDuplicates', 0)
                ->where('retirement', 0)
                ->where('regularize', 0)
                ->where('incompleteData', 0)
            )
            ->where('workforce.active', 2)
            ->where('workforce.total', 3)
            ->has('departments')
            ->has('employmentTypes')
            ->has('engagementTypes')
            ->has('statuses')
            ->has('supervisorOptions', 3)
            ->where('filters.search', '')
            ->where('filters.department', '')
            ->where('filters.status', '')
            ->where('filters.includeInactive', false)
            ->where('filters.attention', null)
            ->where('filters.view', 'employees')
            ->where('filters.sort', 'name')
            ->where('filters.direction', 'asc'),
        );
});

test('employees can be filtered by search, department, and status', function () {
    $user = User::factory()->create();

    $matching = makeEmployeeFixture([
        'name' => 'Jane Doe',
        'email' => 'jane@acme.test',
        'department' => 'Engineering',
        'status' => 'active',
    ]);

    makeEmployeeFixture([
        'name' => 'John Smith',
        'email' => 'john@acme.test',
        'department' => 'Engineering',
        'status' => 'active',
    ]);

    makeEmployeeFixture([
        'name' => 'Jane Inactive',
        'email' => 'jane.inactive@acme.test',
        'department' => 'Sales',
        'status' => 'inactive',
    ]);

    $this->actingAs($user)
        ->get(route('employees.index', [
            'search' => 'Jane',
            'department' => 'Engineering',
            'status' => 'active',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('employees/index')
            ->has('employees', 1)
            ->where('employees.0.id', $matching->id)
            ->where('filters.search', 'Jane')
            ->where('filters.department', 'Engineering')
            ->where('filters.status', 'active')
            ->where('workforce.total', 3),
        );
});

test('employees exclude inactive by default and support include inactive and status filters', function () {
    $user = User::factory()->create();

    $active = makeEmployeeFixture(['name' => 'Active Person', 'status' => 'active']);
    $onLeave = makeEmployeeFixture(['name' => 'On Leave Person', 'status' => 'on_leave']);
    $inactive = makeEmployeeFixture(['name' => 'Inactive Person', 'status' => 'inactive']);

    $this->actingAs($user)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 2)
            ->where('employees.0.id', $active->id)
            ->where('employees.1.id', $onLeave->id)
            ->where('filters.includeInactive', false)
            ->where('workforce.active', 2)
            ->where('workforce.total', 3),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['include_inactive' => 1]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 3)
            ->where('filters.includeInactive', true),
        );

    $this->actingAs($user)
        ->get(route('employees.index', [
            'status' => 'inactive',
            'include_inactive' => 1,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 1)
            ->where('employees.0.id', $inactive->id)
            ->where('filters.status', 'inactive'),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['status' => 'inactive']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 1)
            ->where('employees.0.id', $inactive->id)
            ->where('filters.status', 'inactive')
            ->where('filters.includeInactive', false),
        );

    $this->actingAs($user)
        ->get(route('employees.index', [
            'status' => 'active',
            'include_inactive' => 1,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 1)
            ->where('employees.0.id', $active->id)
            ->where('filters.status', 'active')
            ->where('filters.includeInactive', true),
        );

    expect($onLeave->id)->not->toBeNull();
});

test('attention counts respect the include inactive rule', function () {
    $user = User::factory()->create();

    makeEmployeeFixture(['name' => 'Active Person', 'status' => 'active']);
    makeEmployeeFixture(['name' => 'Inactive Person', 'status' => 'inactive']);

    $this->actingAs($user)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attention.brokenReporting', 1)
            ->where('attention.total', 1)
            ->where('workforce.active', 1)
            ->where('workforce.total', 2),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['include_inactive' => 1]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attention.brokenReporting', 2)
            ->where('attention.total', 2),
        );
});

test('broken reporting attention filter returns employees with missing, self, or inactive supervisors', function () {
    $user = User::factory()->create();

    $supervisor = makeEmployeeFixture(['name' => 'Active Supervisor']);
    $reported = makeEmployeeFixture([
        'name' => 'Properly Reported',
        'supervisor_id' => $supervisor->id,
    ]);
    makeEmployeeFixture(['name' => 'No Supervisor']);
    $inactiveSupervisor = makeEmployeeFixture([
        'name' => 'Inactive Supervisor',
        'status' => 'inactive',
    ]);
    makeEmployeeFixture([
        'name' => 'Under Inactive',
        'supervisor_id' => $inactiveSupervisor->id,
    ]);
    $self = makeEmployeeFixture(['name' => 'Self Supervisor']);
    $self->update(['supervisor_id' => $self->id]);

    $this->actingAs($user)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attention.brokenReporting', 4)
            ->where('attention.total', 4),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['attention' => 'broken-reporting']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 4)
            ->where('employees.0.name', 'Active Supervisor')
            ->where('employees.1.name', 'No Supervisor')
            ->where('employees.2.name', 'Self Supervisor')
            ->where('employees.3.name', 'Under Inactive')
            ->where('filters.attention', 'broken-reporting'),
        );

    expect($reported->id)->not->toBeNull();
});

test('suspected duplicates attention filter returns distinct employees from name/birth and phone groups', function () {
    $user = User::factory()->create();

    makeEmployeeFixture([
        'name' => 'Jane Doe',
        'birth_date' => '1990-01-01',
        'phone' => null,
    ]);
    makeEmployeeFixture([
        'name' => 'jane doe',
        'birth_date' => '1990-01-01',
        'phone' => null,
    ]);
    makeEmployeeFixture([
        'name' => 'Jane Doe',
        'birth_date' => '1991-01-01',
        'phone' => null,
    ]);
    makeEmployeeFixture(['name' => 'Phone One', 'phone' => '555-1111']);
    makeEmployeeFixture(['name' => 'Phone Two', 'phone' => '555-1111']);
    makeEmployeeFixture([
        'name' => 'Jane Doe',
        'birth_date' => '1990-01-01',
        'phone' => '555-1111',
    ]);
    makeEmployeeFixture(['name' => 'Empty Phone One', 'phone' => '']);
    makeEmployeeFixture(['name' => 'Empty Phone Two', 'phone' => '']);
    makeEmployeeFixture(['name' => 'Unique Person', 'phone' => '555-2222']);

    $this->actingAs($user)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attention.suspectedDuplicates', 5)
            ->where('attention.brokenReporting', 9)
            ->where('attention.total', 14),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['attention' => 'suspected-duplicates']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 5)
            ->where('filters.attention', 'suspected-duplicates'),
        );
});

test('retirement attention filter respects the 59 year threshold', function () {
    $user = User::factory()->create();

    $included = makeEmployeeFixture([
        'name' => 'Turning Sixty',
        'birth_date' => Carbon::today()->subYears(59)->toDateString(),
    ]);
    $older = makeEmployeeFixture([
        'name' => 'Already Sixty',
        'birth_date' => Carbon::today()->subYears(65)->toDateString(),
    ]);
    makeEmployeeFixture([
        'name' => 'Too Young',
        'birth_date' => Carbon::today()->subYears(59)->addDay()->toDateString(),
    ]);
    makeEmployeeFixture(['name' => 'No Birth Date', 'birth_date' => null]);
    makeEmployeeFixture([
        'name' => 'Inactive Retired',
        'status' => 'inactive',
        'birth_date' => Carbon::today()->subYears(65)->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attention.retirement', 2)
            ->where('attention.brokenReporting', 4)
            ->where('attention.total', 6),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['attention' => 'retirement']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 2)
            ->where('employees.0.id', $older->id)
            ->where('employees.1.id', $included->id)
            ->where('filters.attention', 'retirement'),
        );
});

test('regularize attention filter follows the six month contract rule', function () {
    $user = User::factory()->create();
    $cutoff = Carbon::today()->addDays(30)->subMonthsNoOverflow(6);

    $overdue = makeEmployeeFixture([
        'name' => 'Contract Overdue',
        'employment_type' => 'contract',
        'hire_date' => Carbon::today()->subMonthsNoOverflow(7)->toDateString(),
    ]);
    $dueToday = makeEmployeeFixture([
        'name' => 'Contract Due',
        'employment_type' => 'contract',
        'hire_date' => Carbon::today()->subMonthsNoOverflow(6)->toDateString(),
    ]);
    makeEmployeeFixture([
        'name' => 'Contract Too New',
        'employment_type' => 'contract',
        'hire_date' => $cutoff->copy()->addDay()->toDateString(),
    ]);
    makeEmployeeFixture([
        'name' => 'Full Time Old',
        'employment_type' => 'full-time',
        'hire_date' => Carbon::today()->subYears(2)->toDateString(),
    ]);
    makeEmployeeFixture([
        'name' => 'Contract No Hire Date',
        'employment_type' => 'contract',
        'hire_date' => null,
    ]);

    $this->actingAs($user)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attention.regularize', 2)
            ->where('attention.brokenReporting', 5)
            ->where('attention.total', 7),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['attention' => 'regularize']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 2)
            ->where('employees.0.id', $dueToday->id)
            ->where('employees.1.id', $overdue->id)
            ->where('filters.attention', 'regularize'),
        );
});

test('incomplete data attention filter detects blank employment fields', function () {
    $user = User::factory()->create();

    $blankDepartment = makeEmployeeFixture(['name' => 'Blank Department']);
    DB::table('employees')
        ->where('id', $blankDepartment->id)
        ->update(['department' => '   ']);

    $blankPosition = makeEmployeeFixture(['name' => 'Blank Position']);
    DB::table('employees')
        ->where('id', $blankPosition->id)
        ->update(['position' => '']);

    makeEmployeeFixture(['name' => 'Complete Person']);

    $this->actingAs($user)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attention.incompleteData', 2)
            ->where('attention.brokenReporting', 3)
            ->where('attention.total', 5),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['attention' => 'incomplete-data']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 2)
            ->where('filters.attention', 'incomplete-data'),
        );
});

test('new hires view returns only hires within the last 30 days and combines with search', function () {
    $user = User::factory()->create();

    $todayHire = makeEmployeeFixture([
        'name' => 'Recent Alice',
        'hire_date' => Carbon::today()->toDateString(),
    ]);
    $thirtyDaysAgo = makeEmployeeFixture([
        'name' => 'Recent Bob',
        'hire_date' => Carbon::today()->subDays(30)->toDateString(),
    ]);
    makeEmployeeFixture([
        'name' => 'Recent Cara',
        'hire_date' => Carbon::today()->subDays(31)->toDateString(),
    ]);
    makeEmployeeFixture([
        'name' => 'Recent No Date',
        'hire_date' => null,
    ]);

    $this->actingAs($user)
        ->get(route('employees.index', ['view' => 'new-hires']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 2)
            ->where('employees.0.id', $todayHire->id)
            ->where('employees.1.id', $thirtyDaysAgo->id)
            ->where('filters.view', 'new-hires'),
        );

    $this->actingAs($user)
        ->get(route('employees.index', [
            'view' => 'new-hires',
            'search' => 'Alice',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 1)
            ->where('employees.0.id', $todayHire->id),
        );
});

test('invalid query parameters fall back to defaults', function () {
    $user = User::factory()->create();
    makeEmployeeFixture(['name' => 'Valid Employee']);

    $this->actingAs($user)
        ->get(route('employees.index', [
            'attention' => 'not-a-filter',
            'sort' => 'email',
            'direction' => 'sideways',
            'view' => 'unknown',
            'status' => 'unknown',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 1)
            ->where('filters.attention', null)
            ->where('filters.sort', 'name')
            ->where('filters.direction', 'asc')
            ->where('filters.view', 'employees')
            ->where('filters.status', ''),
        );
});

test('index can sort by name and date hired', function () {
    $user = User::factory()->create();

    $bob = makeEmployeeFixture([
        'name' => 'Bob Brown',
        'hire_date' => '2020-01-01',
    ]);
    $alice = makeEmployeeFixture([
        'name' => 'Alice Anderson',
        'hire_date' => '2024-01-01',
    ]);

    $this->actingAs($user)
        ->get(route('employees.index', ['sort' => 'name', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('employees.0.id', $alice->id)
            ->where('employees.1.id', $bob->id),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['sort' => 'hire_date']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.direction', 'desc')
            ->where('employees.0.id', $alice->id)
            ->where('employees.1.id', $bob->id),
        );

    $this->actingAs($user)
        ->get(route('employees.index', ['sort' => 'hire_date', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.direction', 'asc')
            ->where('employees.0.id', $bob->id)
            ->where('employees.1.id', $alice->id),
        );
});

test('search matches employee code', function () {
    $user = User::factory()->create();

    $matching = makeEmployeeFixture([
        'name' => 'Cres Marie Ferrer',
        'employee_code' => 'HMC-L-2019-0009',
    ]);
    makeEmployeeFixture([
        'name' => 'Other Person',
        'employee_code' => 'HMC-L-2020-0001',
    ]);

    $this->actingAs($user)
        ->get(route('employees.index', ['search' => 'hmc-l-2019']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 1)
            ->where('employees.0.id', $matching->id),
        );
});

test('authenticated users can create an employee with assignment fields', function () {
    $user = User::factory()->create();
    $supervisor = makeEmployeeFixture(['name' => 'Supervisor Person']);

    $this->actingAs($user)
        ->post(route('employees.store'), employeePayloadFixture([
            'name' => 'Ada Lovelace',
            'email' => 'ADA@Example.com',
            'phone' => '+1 555 0100',
            'position' => 'Software Engineer',
            'department' => 'Engineering',
            'employment_type' => 'full-time',
            'engagement_type' => 'agency',
            'status' => 'active',
            'employee_code' => 'HMC-L-2026-0001',
            'supervisor_id' => $supervisor->id,
            'birth_date' => '1990-05-15',
            'hire_date' => '2024-06-01',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.index'));

    $employee = Employee::query()->where('email', 'ada@example.com')->sole();

    expect($employee->name)->toBe('Ada Lovelace');
    expect($employee->position)->toBe('Software Engineer');
    expect($employee->department)->toBe('Engineering');
    expect($employee->employment_type)->toBe('full-time');
    expect($employee->engagement_type)->toBe('agency');
    expect($employee->status)->toBe('active');
    expect($employee->employee_code)->toBe('HMC-L-2026-0001');
    expect($employee->supervisor_id)->toBe($supervisor->id);
    expect($employee->birth_date?->format('Y-m-d'))->toBe('1990-05-15');
    expect($employee->hire_date?->format('Y-m-d'))->toBe('2024-06-01');
});

test('employee creation validates required fields and unique email', function () {
    $user = User::factory()->create();
    makeEmployeeFixture(['email' => 'taken@example.com']);

    $this->actingAs($user)
        ->from(route('employees.index'))
        ->post(route('employees.store'), [
            'name' => '',
            'email' => 'taken@example.com',
            'position' => '',
            'department' => '',
            'employment_type' => 'invalid',
            'engagement_type' => 'invalid',
            'status' => 'invalid',
            'hire_date' => 'not-a-date',
        ])
        ->assertSessionHasErrors([
            'name',
            'email',
            'position',
            'department',
            'employment_type',
            'engagement_type',
            'status',
            'hire_date',
        ])
        ->assertRedirect(route('employees.index'));

    expect(Employee::query()->count())->toBe(1);
});

test('employee creation rejects duplicate employee codes', function () {
    $user = User::factory()->create();
    makeEmployeeFixture(['employee_code' => 'HMC-L-2026-0001']);

    $this->actingAs($user)
        ->from(route('employees.index'))
        ->post(route('employees.store'), employeePayloadFixture([
            'employee_code' => 'HMC-L-2026-0001',
        ]))
        ->assertSessionHasErrors('employee_code')
        ->assertRedirect(route('employees.index'));
});

test('employee creation rejects birth dates in the future', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('employees.index'))
        ->post(route('employees.store'), employeePayloadFixture([
            'birth_date' => Carbon::tomorrow()->toDateString(),
        ]))
        ->assertSessionHasErrors('birth_date')
        ->assertRedirect(route('employees.index'));
});

test('employee creation rejects unknown engagement types', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('employees.index'))
        ->post(route('employees.store'), employeePayloadFixture([
            'engagement_type' => 'freelance',
        ]))
        ->assertSessionHasErrors('engagement_type')
        ->assertRedirect(route('employees.index'));
});

test('authenticated users can update an employee', function () {
    $user = User::factory()->create();
    $supervisor = makeEmployeeFixture(['name' => 'Supervisor Person']);
    $employee = Employee::factory()->create([
        'email' => 'before@example.com',
    ]);

    $this->actingAs($user)
        ->put(route('employees.update', $employee), employeePayloadFixture([
            'name' => 'Updated Name',
            'email' => 'after@example.com',
            'phone' => '555-1234',
            'position' => 'Engineering Manager',
            'department' => 'Engineering',
            'employment_type' => 'part-time',
            'engagement_type' => 'agency',
            'status' => 'on_leave',
            'employee_code' => 'HMC-L-2026-0002',
            'supervisor_id' => $supervisor->id,
            'birth_date' => '1985-03-20',
            'hire_date' => '2022-01-15',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.index'));

    $employee->refresh();

    expect($employee->name)->toBe('Updated Name');
    expect($employee->email)->toBe('after@example.com');
    expect($employee->position)->toBe('Engineering Manager');
    expect($employee->employment_type)->toBe('part-time');
    expect($employee->engagement_type)->toBe('agency');
    expect($employee->status)->toBe('on_leave');
    expect($employee->employee_code)->toBe('HMC-L-2026-0002');
    expect($employee->supervisor_id)->toBe($supervisor->id);
    expect($employee->birth_date?->format('Y-m-d'))->toBe('1985-03-20');
    expect($employee->hire_date?->format('Y-m-d'))->toBe('2022-01-15');
});

test('updating an employee cannot set themselves as supervisor', function () {
    $user = User::factory()->create();
    $employee = makeEmployeeFixture(['name' => 'Self Boss']);

    $this->actingAs($user)
        ->from(route('employees.index'))
        ->put(route('employees.update', $employee), employeePayloadFixture([
            'name' => $employee->name,
            'email' => $employee->email,
            'position' => $employee->position,
            'department' => $employee->department,
            'supervisor_id' => $employee->id,
        ]))
        ->assertSessionHasErrors('supervisor_id')
        ->assertRedirect(route('employees.index'));
});

test('updating an employee keeps its own email valid', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create([
        'email' => 'same@example.com',
    ]);

    $this->actingAs($user)
        ->put(route('employees.update', $employee), employeePayloadFixture([
            'name' => 'Same Email',
            'email' => 'same@example.com',
            'phone' => null,
            'position' => $employee->position,
            'department' => $employee->department,
            'employment_type' => $employee->employment_type,
            'engagement_type' => $employee->engagement_type,
            'status' => $employee->status,
            'hire_date' => null,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.index'));

    expect($employee->refresh()->name)->toBe('Same Email');
});

test('updating an employee cannot use another employee email', function () {
    $user = User::factory()->create();
    makeEmployeeFixture(['email' => 'other@example.com']);
    $employee = Employee::factory()->create(['email' => 'mine@example.com']);

    $this->actingAs($user)
        ->from(route('employees.index'))
        ->put(route('employees.update', $employee), employeePayloadFixture([
            'name' => $employee->name,
            'email' => 'other@example.com',
            'position' => $employee->position,
            'department' => $employee->department,
            'employment_type' => $employee->employment_type,
            'engagement_type' => $employee->engagement_type,
            'status' => $employee->status,
        ]))
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('employees.index'));
});

test('updating an employee cannot duplicate another employee code', function () {
    $user = User::factory()->create();
    makeEmployeeFixture(['employee_code' => 'HMC-L-2026-0001']);
    $employee = makeEmployeeFixture([
        'name' => 'Second Employee',
        'email' => 'second@example.com',
    ]);

    $this->actingAs($user)
        ->from(route('employees.index'))
        ->put(route('employees.update', $employee), employeePayloadFixture([
            'name' => $employee->name,
            'email' => $employee->email,
            'position' => $employee->position,
            'department' => $employee->department,
            'employee_code' => 'HMC-L-2026-0001',
        ]))
        ->assertSessionHasErrors('employee_code')
        ->assertRedirect(route('employees.index'));
});

test('supervisor relation serializes into the employee row including inactive supervisors', function () {
    $user = User::factory()->create();

    $activeSupervisor = makeEmployeeFixture([
        'name' => 'Active Supervisor',
        'position' => 'Operations Lead',
        'status' => 'active',
    ]);
    $inactiveSupervisor = makeEmployeeFixture([
        'name' => 'Inactive Supervisor',
        'position' => 'Former Lead',
        'status' => 'inactive',
    ]);

    makeEmployeeFixture([
        'name' => 'Target Active',
        'supervisor_id' => $activeSupervisor->id,
    ]);
    makeEmployeeFixture([
        'name' => 'Target Inactive',
        'supervisor_id' => $inactiveSupervisor->id,
    ]);

    $this->actingAs($user)
        ->get(route('employees.index', ['search' => 'Target']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 2)
            ->where('employees.0.name', 'Target Active')
            ->where('employees.0.supervisor.id', $activeSupervisor->id)
            ->where('employees.0.supervisor.name', 'Active Supervisor')
            ->where('employees.0.supervisor.position', 'Operations Lead')
            ->where('employees.0.supervisor.status', 'active')
            ->where('employees.1.name', 'Target Inactive')
            ->where('employees.1.supervisor.id', $inactiveSupervisor->id)
            ->where('employees.1.supervisor.position', 'Former Lead')
            ->where('employees.1.supervisor.status', 'inactive'),
        );
});

test('authenticated users can delete an employee', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($user)
        ->delete(route('employees.destroy', $employee))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.index'));

    expect($employee->fresh())->toBeNull();
});

test('deleting a supervisor clears the supervisor reference on their reports', function () {
    $user = User::factory()->create();
    $supervisor = makeEmployeeFixture(['name' => 'Supervisor To Remove']);
    $report = makeEmployeeFixture([
        'name' => 'Direct Report',
        'supervisor_id' => $supervisor->id,
    ]);

    $this->actingAs($user)
        ->delete(route('employees.destroy', $supervisor))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.index'));

    expect($supervisor->fresh())->toBeNull();
    expect($report->fresh()?->supervisor_id)->toBeNull();
});
