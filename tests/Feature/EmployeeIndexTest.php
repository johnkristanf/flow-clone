<?php

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\EmployeeSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-06-15 10:00:00'));
});

afterEach(function () {
    Carbon::setTestNow(null);
});

/**
 * @return array<string, mixed>
 */
function employeePageProps(TestResponse $response): array
{
    $response->assertOk();
    $page = json_decode(json_encode($response->viewData('page')), true);

    return $page['props'];
}

/**
 * @return list<string>
 */
function employeeNames(TestResponse $response): array
{
    return array_column(employeePageProps($response)['employees'], 'name');
}

function actingEmployeeUser(): User
{
    return User::factory()->create();
}

test('guests are redirected to login from employees index', function () {
    $response = $this->get(route('employees.index'));

    $response->assertRedirect(route('login'));
});

test('unverified users are redirected to email verification', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('employees.index'));

    $response->assertRedirect(route('verification.notice'));
});

test('employees route uses expected path and name', function () {
    expect(route('employees.index', absolute: false))->toBe('/people/employees');
});

test('authenticated users can view the employees inertia page with core props', function () {
    $user = actingEmployeeUser();
    $supervisor = Employee::factory()->create([
        'name' => 'Ferdinand Galang',
        'department' => 'Executives',
        'position' => 'President & COO',
    ]);
    $employee = Employee::factory()->supervisedBy($supervisor)->create([
        'name' => 'Cres Marie Ferrer',
        'employee_code' => 'HMC-L-2019-0009',
        'department' => 'Executives',
        'position' => 'Senior Vice President',
        'engagement_type' => Employee::ENGAGEMENT_DIRECT_HIRE,
        'employment_type' => Employee::EMPLOYMENT_FULL_TIME,
        'hire_date' => '2019-02-01',
        'birth_date' => '1982-05-20',
    ]);

    $response = $this->actingAs($user)->get(route('employees.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('employees/index')
        ->where('filters', [
            'search' => '',
            'department' => null,
            'status' => null,
            'include_inactive' => false,
            'attention' => null,
            'view' => 'employees',
            'sort' => 'name',
            'direction' => 'asc',
        ])
        ->where('attentionCounts', [
            'broken_reporting' => 1,
            'duplicates' => 0,
            'retirement' => 0,
            'regularize' => 0,
            'incomplete' => 0,
        ])
        ->where('attentionTotal', 1)
        ->where('workforceCounts.visible', 2)
        ->where('workforceCounts.active_workforce', 2)
        ->where('workforceCounts.total', 2)
        ->has('filterOptions.departments', 1)
        ->where('filterOptions.departments.0', 'Executives')
        ->where('filterOptions.statuses', [
            ['value' => 'active', 'label' => 'Active'],
            ['value' => 'on_leave', 'label' => 'On leave'],
            ['value' => 'inactive', 'label' => 'Inactive'],
        ])
        ->where('employees.0.id', $employee->id)
        ->where('employees.0.name', 'Cres Marie Ferrer')
        ->where('employees.0.supervisor', [
            'id' => $supervisor->id,
            'name' => 'Ferdinand Galang',
            'position' => 'President & COO',
        ])
    );
});

test('inactive employees are hidden by default and shown with include inactive', function () {
    $user = actingEmployeeUser();
    Employee::factory()->active()->create(['name' => 'Active Employee']);
    Employee::factory()->onLeave()->create(['name' => 'On Leave Employee']);
    Employee::factory()->inactive()->create(['name' => 'Inactive Employee']);

    $default = $this->actingAs($user)->get(route('employees.index'));
    expect(employeeNames($default))->toEqualCanonicalizing(['Active Employee', 'On Leave Employee']);
    expect(employeePageProps($default)['workforceCounts'])->toMatchArray([
        'visible' => 2,
        'active_workforce' => 2,
        'total' => 3,
    ]);

    $included = $this->actingAs($user)->get(route('employees.index', ['include_inactive' => '1']));
    expect(employeeNames($included))->toEqualCanonicalizing([
        'Active Employee',
        'On Leave Employee',
        'Inactive Employee',
    ]);
    expect(employeePageProps($included)['filters']['include_inactive'])->toBeTrue();

    $falseValue = $this->actingAs($user)->get(route('employees.index', ['include_inactive' => '0']));
    expect(employeeNames($falseValue))->toEqualCanonicalizing(['Active Employee', 'On Leave Employee']);

    $invalidValue = $this->actingAs($user)->get(route('employees.index', ['include_inactive' => 'not-a-boolean']));
    expect(employeePageProps($invalidValue)['filters']['include_inactive'])->toBeFalse();
});

test('explicit status filter overrides include inactive', function () {
    $user = actingEmployeeUser();
    Employee::factory()->active()->create(['name' => 'Active Employee']);
    Employee::factory()->onLeave()->create(['name' => 'On Leave Employee']);
    Employee::factory()->inactive()->create(['name' => 'Inactive Employee']);

    $inactiveWithInclude = $this->actingAs($user)->get(route('employees.index', [
        'status' => 'inactive',
        'include_inactive' => '1',
    ]));
    expect(employeeNames($inactiveWithInclude))->toBe(['Inactive Employee']);
    expect(employeePageProps($inactiveWithInclude)['filters']['status'])->toBe('inactive');

    $activeWithInclude = $this->actingAs($user)->get(route('employees.index', [
        'status' => 'active',
        'include_inactive' => '1',
    ]));
    expect(employeeNames($activeWithInclude))->toBe(['Active Employee']);

    $invalidStatus = $this->actingAs($user)->get(route('employees.index', ['status' => 'retired']));
    expect(employeePageProps($invalidStatus)['filters']['status'])->toBeNull();
    expect(employeeNames($invalidStatus))->toEqualCanonicalizing(['Active Employee', 'On Leave Employee']);
});

test('search matches all supported fields case-insensitively and trims input', function () {
    $user = actingEmployeeUser();
    $target = Employee::factory()->create([
        'name' => 'Cres Marie Ferrer',
        'employee_code' => 'HMC-L-2019-0009',
        'email' => 'cres.ferrer@example.com',
        'phone' => '0917-294-7000',
        'position' => 'Senior Vice President',
        'department' => 'Executive Office',
    ]);
    Employee::factory()->create([
        'name' => 'Other Person',
        'employee_code' => 'HMC-L-2020-9999',
        'email' => 'other@example.com',
        'phone' => '0917-111-1111',
        'position' => 'Warehouse Keeper',
        'department' => 'Refinery',
    ]);

    foreach (['cres marie', 'hmc-l-2019-0009', 'CRES.FERRER', '294-7000', 'senior vice', 'executive office'] as $term) {
        $response = $this->actingAs($user)->get(route('employees.index', ['search' => "  {$term}  "]));

        expect(employeeNames($response))->toBe([$target->name], "Failed searching for [{$term}]");
        expect(employeePageProps($response)['filters']['search'])->toBe($term);
    }
});

test('search treats wildcard characters as plain text', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create(['name' => 'Plain Employee']);
    Employee::factory()->create(['name' => '100% Match']);
    Employee::factory()->create(['name' => 'Under_score']);

    $percent = $this->actingAs($user)->get(route('employees.index', ['search' => '%']));
    expect(employeeNames($percent))->toBe(['100% Match']);

    $underscore = $this->actingAs($user)->get(route('employees.index', ['search' => '_']));
    expect(employeeNames($underscore))->toBe(['Under_score']);
});

test('department and status filters match exactly', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create(['name' => 'Refinery Active', 'department' => 'Refinery', 'status' => 'active']);
    Employee::factory()->create(['name' => 'Refinery Leave', 'department' => 'Refinery', 'status' => 'on_leave']);
    Employee::factory()->create(['name' => 'Finance Active', 'department' => 'Finance', 'status' => 'active']);

    $byDepartment = $this->actingAs($user)->get(route('employees.index', ['department' => 'Refinery']));
    expect(employeeNames($byDepartment))->toEqualCanonicalizing(['Refinery Active', 'Refinery Leave']);

    $partial = $this->actingAs($user)->get(route('employees.index', ['department' => 'Refin']));
    expect(employeePageProps($partial)['filters']['department'])->toBeNull();
    expect(employeeNames($partial))->toEqualCanonicalizing(['Refinery Active', 'Refinery Leave', 'Finance Active']);

    $byStatus = $this->actingAs($user)->get(route('employees.index', ['status' => 'on_leave']));
    expect(employeeNames($byStatus))->toBe(['Refinery Leave']);
});

test('new hires view includes hire dates within the last 30 days inclusive', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create(['name' => 'Hired Today', 'hire_date' => '2026-06-15', 'department' => 'Finance']);
    Employee::factory()->create(['name' => 'Hired 30 Days Ago', 'hire_date' => '2026-05-16', 'department' => 'Refinery']);
    Employee::factory()->create(['name' => 'Hired 31 Days Ago', 'hire_date' => '2026-05-15', 'department' => 'Executives']);
    Employee::factory()->create(['name' => 'Hired Tomorrow', 'hire_date' => '2026-06-16', 'department' => 'Executives']);
    Employee::factory()->create(['name' => 'No Hire Date', 'hire_date' => null, 'department' => 'Executives']);

    $newHires = $this->actingAs($user)->get(route('employees.index', ['view' => 'new-hires']));
    expect(employeeNames($newHires))->toEqualCanonicalizing(['Hired Today', 'Hired 30 Days Ago']);
    expect(employeePageProps($newHires)['filters']['view'])->toBe('new-hires');

    $all = $this->actingAs($user)->get(route('employees.index', ['view' => 'all']));
    expect(employeePageProps($all)['filters']['view'])->toBe('employees');

    $filteredNewHire = $this->actingAs($user)->get(route('employees.index', [
        'view' => 'new-hires',
        'department' => 'Finance',
    ]));
    expect(employeePageProps($filteredNewHire)['filters'])->toMatchArray([
        'view' => 'new-hires',
        'department' => 'Finance',
    ]);
    expect(employeeNames($filteredNewHire))->toBe(['Hired Today']);
});

test('broken reporting line filter matches missing self and inactive supervisors', function () {
    $user = actingEmployeeUser();
    $inactiveSupervisor = Employee::factory()->inactive()->create(['name' => 'Inactive Boss']);
    $activeSupervisor = Employee::factory()->active()->create(['name' => 'Active Boss']);

    Employee::factory()->create(['name' => 'No Supervisor', 'supervisor_id' => null]);
    $self = Employee::factory()->create(['name' => 'Self Supervisor', 'supervisor_id' => null]);
    $self->update(['supervisor_id' => $self->id]);
    Employee::factory()->create(['name' => 'Inactive Boss Report', 'supervisor_id' => $inactiveSupervisor->id]);
    Employee::factory()->create(['name' => 'Active Boss Report', 'supervisor_id' => $activeSupervisor->id]);

    $response = $this->actingAs($user)->get(route('employees.index', ['attention' => 'broken_reporting']));

    expect(employeeNames($response))->toEqualCanonicalizing([
        'Active Boss',
        'No Supervisor',
        'Self Supervisor',
        'Inactive Boss Report',
    ]);
    expect(employeePageProps($response)['filters']['attention'])->toBe('broken_reporting');
});

test('duplicates filter matches same name and birth date or shared phone', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create([
        'name' => 'Ana Lopez',
        'birth_date' => '1990-07-07',
        'phone' => '0917-000-0001',
    ]);
    Employee::factory()->create([
        'name' => 'ANA LOPEZ',
        'birth_date' => '1990-07-07',
        'phone' => '0917-000-0002',
    ]);
    Employee::factory()->create([
        'name' => 'Paolo Santos',
        'birth_date' => '1989-03-03',
        'phone' => '0917-555-0101',
    ]);
    Employee::factory()->create([
        'name' => 'Paula Santos',
        'birth_date' => '1993-08-08',
        'phone' => '0917-555-0101',
    ]);
    Employee::factory()->create([
        'name' => 'Same Name No Birth',
        'birth_date' => null,
        'phone' => null,
    ]);
    Employee::factory()->create([
        'name' => 'Same Name No Birth',
        'birth_date' => null,
        'phone' => null,
    ]);
    Employee::factory()->create([
        'name' => 'Empty Phone A',
        'birth_date' => '1991-01-01',
        'phone' => null,
    ]);
    Employee::factory()->create([
        'name' => 'Empty Phone B',
        'birth_date' => '1992-02-02',
        'phone' => '',
    ]);

    $response = $this->actingAs($user)->get(route('employees.index', ['attention' => 'duplicates']));

    expect(employeeNames($response))->toEqualCanonicalizing([
        'Ana Lopez',
        'ANA LOPEZ',
        'Paolo Santos',
        'Paula Santos',
    ]);
});

test('retirement filter matches birth date at or before 59 year boundary', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create(['name' => 'Exact Boundary', 'birth_date' => '1967-06-15']);
    Employee::factory()->create(['name' => 'One Day Younger', 'birth_date' => '1967-06-16']);
    Employee::factory()->create(['name' => 'Older', 'birth_date' => '1960-01-01']);
    Employee::factory()->create(['name' => 'No Birth Date', 'birth_date' => null]);

    $response = $this->actingAs($user)->get(route('employees.index', ['attention' => 'retirement']));

    expect(employeeNames($response))->toEqualCanonicalizing(['Exact Boundary', 'Older']);
});

test('regularize filter matches contract employees due within 30 days or overdue', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create([
        'name' => 'Overdue Contract',
        'employment_type' => 'contract',
        'hire_date' => '2025-01-01',
    ]);
    Employee::factory()->create([
        'name' => 'Due Exactly 30 Days',
        'employment_type' => 'contract',
        'hire_date' => '2026-01-15',
    ]);
    Employee::factory()->create([
        'name' => 'Due 31 Days',
        'employment_type' => 'contract',
        'hire_date' => '2026-01-16',
    ]);
    Employee::factory()->create([
        'name' => 'Regular Due',
        'employment_type' => 'full_time',
        'hire_date' => '2026-01-15',
    ]);
    Employee::factory()->create([
        'name' => 'No Hire Date',
        'employment_type' => 'contract',
        'hire_date' => null,
    ]);

    $response = $this->actingAs($user)->get(route('employees.index', ['attention' => 'regularize']));

    expect(employeeNames($response))->toEqualCanonicalizing([
        'Overdue Contract',
        'Due Exactly 30 Days',
    ]);
});

test('incomplete filter matches null or blank required fields', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create([
        'name' => 'No Department',
        'department' => null,
        'position' => 'Analyst',
        'employment_type' => 'full_time',
    ]);
    Employee::factory()->create([
        'name' => 'Blank Position',
        'department' => 'Finance',
        'position' => '   ',
        'employment_type' => 'full_time',
    ]);
    Employee::factory()->create([
        'name' => 'No Employment Type',
        'department' => 'Finance',
        'position' => 'Analyst',
        'employment_type' => null,
    ]);
    Employee::factory()->create([
        'name' => 'Complete Employee',
        'department' => 'Finance',
        'position' => 'Analyst',
        'employment_type' => 'full_time',
    ]);

    $response = $this->actingAs($user)->get(route('employees.index', ['attention' => 'incomplete']));

    expect(employeeNames($response))->toEqualCanonicalizing([
        'No Department',
        'Blank Position',
        'No Employment Type',
    ]);
});

test('attention counts apply each rule and boundary correctly', function () {
    $user = actingEmployeeUser();

    // Broken reporting: missing supervisor, self supervisor, inactive supervisor.
    $inactiveSupervisor = Employee::factory()->inactive()->create(['name' => 'Inactive Supervisor', 'birth_date' => '1990-01-01']);
    $self = Employee::factory()->active()->create(['name' => 'Self Supervisor', 'birth_date' => '1990-01-01', 'phone' => '0917-100-0001']);
    $self->update(['supervisor_id' => $self->id]);
    Employee::factory()->active()->create([
        'name' => 'Inactive Supervisor Report',
        'supervisor_id' => $inactiveSupervisor->id,
        'birth_date' => '1990-01-01',
    ]);
    Employee::factory()->active()->create([
        'name' => 'Well Supervised',
        'supervisor_id' => $self->id,
        'birth_date' => '1990-01-01',
        'phone' => '0917-100-0002',
    ]);

    // Duplicates: name + birth date, and shared phone.
    Employee::factory()->create(['name' => 'Ana Lopez', 'birth_date' => '1990-07-07', 'phone' => '0917-200-0001']);
    Employee::factory()->create(['name' => 'ANA LOPEZ', 'birth_date' => '1990-07-07', 'phone' => '0917-200-0002']);
    Employee::factory()->create(['name' => 'Paolo Santos', 'birth_date' => '1989-03-03', 'phone' => '0917-300-0001']);
    Employee::factory()->create(['name' => 'Paula Santos', 'birth_date' => '1993-08-08', 'phone' => '0917-300-0001']);

    // Retirement boundary.
    Employee::factory()->create(['name' => 'Retirement Boundary', 'birth_date' => '1967-06-15', 'phone' => '0917-400-0001']);
    Employee::factory()->create(['name' => 'One Day Younger', 'birth_date' => '1967-06-16', 'phone' => '0917-400-0002']);

    // Regularize boundary.
    Employee::factory()->create([
        'name' => 'Regularize Overdue',
        'employment_type' => 'contract',
        'hire_date' => '2025-01-01',
        'phone' => '0917-500-0001',
    ]);
    Employee::factory()->create([
        'name' => 'Regularize Boundary',
        'employment_type' => 'contract',
        'hire_date' => '2026-01-15',
        'phone' => '0917-500-0002',
    ]);
    Employee::factory()->create([
        'name' => 'Regularize Not Due',
        'employment_type' => 'contract',
        'hire_date' => '2026-01-16',
        'phone' => '0917-500-0003',
    ]);

    // Incomplete: multiple missing fields count once.
    Employee::factory()->create([
        'name' => 'Incomplete Employee',
        'department' => ' ',
        'position' => null,
        'employment_type' => '',
        'phone' => '0917-600-0001',
    ]);

    // Inactive employee should not contribute to default counts.
    Employee::factory()->inactive()->create([
        'name' => 'Inactive Incomplete',
        'department' => null,
        'position' => null,
        'employment_type' => null,
        'phone' => '0917-700-0001',
    ]);

    $response = $this->actingAs($user)->get(route('employees.index'));

    $props = employeePageProps($response);
    expect($props['attentionCounts'])->toMatchArray([
        'broken_reporting' => 12,
        'duplicates' => 4,
        'retirement' => 1,
        'regularize' => 2,
        'incomplete' => 1,
    ]);
    expect($props['attentionTotal'])->toBe(array_sum($props['attentionCounts']));
});

test('include inactive includes inactive employees in attention counts', function () {
    $user = actingEmployeeUser();
    Employee::factory()->inactive()->create([
        'name' => 'Inactive Incomplete',
        'department' => null,
        'position' => null,
        'employment_type' => null,
    ]);

    $default = employeePageProps($this->actingAs($user)->get(route('employees.index')));
    expect($default['attentionCounts']['incomplete'])->toBe(0);
    expect($default['attentionTotal'])->toBe(0);

    $included = employeePageProps($this->actingAs($user)->get(route('employees.index', ['include_inactive' => '1'])));
    expect($included['attentionCounts']['incomplete'])->toBe(1);
    expect($included['attentionTotal'])->toBe(array_sum($included['attentionCounts']));
});

test('attention counts remain stable under search department status attention and sort changes', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create(['name' => 'Alice Alpha', 'department' => 'Finance']);
    Employee::factory()->create([
        'name' => 'Bob Beta',
        'department' => 'Refinery',
        'employment_type' => 'contract',
        'hire_date' => '2025-01-01',
    ]);
    Employee::factory()->inactive()->create([
        'name' => 'Cara Inactive',
        'department' => 'Finance',
        'department' => null,
        'position' => null,
        'employment_type' => null,
    ]);

    $baseline = employeePageProps($this->actingAs($user)->get(route('employees.index')));
    expect($baseline['attentionCounts'])->toBe([
        'broken_reporting' => 2,
        'duplicates' => 0,
        'retirement' => 0,
        'regularize' => 1,
        'incomplete' => 0,
    ]);

    $queries = [
        ['search' => 'Alice'],
        ['department' => 'Finance'],
        ['status' => 'inactive'],
        ['attention' => 'regularize'],
        ['sort' => 'date_hired', 'direction' => 'asc'],
        ['search' => 'zzzz-no-match', 'department' => 'Finance', 'attention' => 'retirement'],
    ];

    foreach ($queries as $query) {
        $props = employeePageProps($this->actingAs($user)->get(route('employees.index', $query)));
        expect($props['attentionCounts'])->toBe($baseline['attentionCounts']);
        expect($props['attentionTotal'])->toBe($baseline['attentionTotal']);
    }
});

test('attention total is the sum of card counts and employees may count in multiple cards', function () {
    $user = actingEmployeeUser();
    $supervisor = Employee::factory()->active()->create([
        'name' => 'Supervisor',
        'birth_date' => '1990-01-01',
        'phone' => '0917-800-0000',
        'department' => 'Finance',
        'position' => 'Manager',
        'employment_type' => 'full_time',
    ]);

    // Counts in broken reporting, duplicates, retirement, regularize, and incomplete.
    Employee::factory()->create([
        'name' => 'Multi Issue',
        'birth_date' => '1960-01-01',
        'phone' => '0917-800-0001',
        'department' => ' ',
        'position' => null,
        'employment_type' => 'contract',
        'hire_date' => '2024-01-01',
        'supervisor_id' => null,
    ]);
    Employee::factory()->create([
        'name' => 'MULTI ISSUE',
        'birth_date' => '1960-01-01',
        'phone' => '0917-800-0001',
        'department' => 'Finance',
        'position' => 'Analyst',
        'employment_type' => 'full_time',
        'hire_date' => '2024-01-01',
        'supervisor_id' => $supervisor->id,
    ]);

    $props = employeePageProps($this->actingAs($user)->get(route('employees.index')));

    expect($props['attentionCounts']['broken_reporting'])->toBeGreaterThanOrEqual(1);
    expect($props['attentionCounts']['duplicates'])->toBe(2);
    expect($props['attentionCounts']['retirement'])->toBe(2);
    expect($props['attentionCounts']['regularize'])->toBe(1);
    expect($props['attentionCounts']['incomplete'])->toBe(1);
    expect($props['attentionTotal'])->toBe(array_sum($props['attentionCounts']));
});

test('name and date hired sorting defaults and invalid fallbacks work', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create(['name' => 'charlie', 'hire_date' => '2020-01-01']);
    Employee::factory()->create(['name' => 'Alice', 'hire_date' => '2022-01-01']);
    Employee::factory()->create(['name' => 'bob', 'hire_date' => null]);
    Employee::factory()->create(['name' => 'David', 'hire_date' => '2024-01-01']);

    $default = $this->actingAs($user)->get(route('employees.index'));
    expect(employeeNames($default))->toBe(['Alice', 'bob', 'charlie', 'David']);
    expect(employeePageProps($default)['filters'])->toMatchArray([
        'sort' => 'name',
        'direction' => 'asc',
    ]);

    $nameDesc = $this->actingAs($user)->get(route('employees.index', [
        'sort' => 'name',
        'direction' => 'desc',
    ]));
    expect(employeeNames($nameDesc))->toBe(['David', 'charlie', 'bob', 'Alice']);

    $dateDesc = $this->actingAs($user)->get(route('employees.index', [
        'sort' => 'date_hired',
    ]));
    expect(employeePageProps($dateDesc)['filters'])->toMatchArray([
        'sort' => 'date_hired',
        'direction' => 'desc',
    ]);
    expect(array_slice(employeeNames($dateDesc), 0, 3))->toBe(['David', 'Alice', 'charlie']);

    $dateAsc = $this->actingAs($user)->get(route('employees.index', [
        'sort' => 'date_hired',
        'direction' => 'asc',
    ]));
    expect(array_slice(employeeNames($dateAsc), 1, 3))->toBe(['charlie', 'Alice', 'David']);

    $invalid = $this->actingAs($user)->get(route('employees.index', [
        'sort' => 'position',
        'direction' => 'sideways',
    ]));
    expect(employeePageProps($invalid)['filters'])->toMatchArray([
        'sort' => 'name',
        'direction' => 'asc',
    ]);

    $invalidDirectionOnDate = $this->actingAs($user)->get(route('employees.index', [
        'sort' => 'date_hired',
        'direction' => 'sideways',
    ]));
    expect(employeePageProps($invalidDirectionOnDate)['filters'])->toMatchArray([
        'sort' => 'date_hired',
        'direction' => 'desc',
    ]);
});

test('supervisor data is serialized on rows and null when absent', function () {
    $user = actingEmployeeUser();
    $supervisor = Employee::factory()->create([
        'name' => 'Lutgarda Garcia',
        'position' => 'Supervisor (Refinery)',
    ]);
    Employee::factory()->supervisedBy($supervisor)->create(['name' => 'Bench Martanes']);
    Employee::factory()->withoutSupervisor()->create(['name' => 'Liza Domingo']);

    $response = $this->actingAs($user)->get(route('employees.index'));
    $props = employeePageProps($response);
    $rows = collect($props['employees'])->keyBy('name');

    expect($rows['Bench Martanes']['supervisor'])->toBe([
        'id' => $supervisor->id,
        'name' => 'Lutgarda Garcia',
        'position' => 'Supervisor (Refinery)',
    ]);
    expect($rows['Liza Domingo']['supervisor'])->toBeNull();
});

test('empty database returns empty employee rows and zeroed computed counts', function () {
    $user = actingEmployeeUser();

    $response = $this->actingAs($user)->get(route('employees.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('employees/index')
        ->has('employees', 0)
        ->where('attentionCounts', [
            'broken_reporting' => 0,
            'duplicates' => 0,
            'retirement' => 0,
            'regularize' => 0,
            'incomplete' => 0,
        ])
        ->where('attentionTotal', 0)
        ->where('workforceCounts', [
            'visible' => 0,
            'active_workforce' => 0,
            'total' => 0,
        ])
        ->where('filterOptions.departments', [])
        ->where('filters', [
            'search' => '',
            'department' => null,
            'status' => null,
            'include_inactive' => false,
            'attention' => null,
            'view' => 'employees',
            'sort' => 'name',
            'direction' => 'asc',
        ])
    );
});

test('filter options list unique sorted non-blank departments', function () {
    $user = actingEmployeeUser();
    Employee::factory()->create(['department' => 'Refinery']);
    Employee::factory()->create(['department' => 'Finance']);
    Employee::factory()->create(['department' => 'Refinery']);
    Employee::factory()->create(['department' => ' ']);
    Employee::factory()->create(['department' => null]);

    $props = employeePageProps($this->actingAs($user)->get(route('employees.index')));

    expect($props['filterOptions']['departments'])->toBe(['Finance', 'Refinery']);
});

test('demo seeder includes screenshot employees and every attention category', function () {
    $user = actingEmployeeUser();
    $this->seed(EmployeeSeeder::class);

    $props = employeePageProps($this->actingAs($user)->get(route('employees.index', ['include_inactive' => '1', 'search' => 'Cres Marie Ferrer'])));
    expect(array_column($props['employees'], 'employee_code'))->toBe(['HMC-L-2019-0009']);

    $allProps = employeePageProps($this->actingAs($user)->get(route('employees.index', ['include_inactive' => '1'])));
    $codes = array_column($allProps['employees'], 'employee_code');
    foreach (['HMC-L-2019-0009', 'HMC-L-2013-0201', 'HMC-L-2025-2947', 'HMC-L-2013-0186'] as $code) {
        expect($codes)->toContain($code);
    }

    foreach ($allProps['attentionCounts'] as $key => $count) {
        expect($count)->toBeGreaterThan(0, "Expected attention category [{$key}] to have seeded records.");
    }
    expect($allProps['attentionTotal'])->toBe(array_sum($allProps['attentionCounts']));
});
