<?php

use App\Models\Employee;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page from the employees page', function () {
    $this->get(route('employees.index'))
        ->assertRedirect(route('login'));

    $this->post(route('employees.store'), [])
        ->assertRedirect(route('login'));
});

test('authenticated users can visit the employees page', function () {
    $user = User::factory()->create();
    $employees = collect([
        Employee::factory()->create(['name' => 'Alice Anderson', 'status' => 'active']),
        Employee::factory()->create(['name' => 'Bob Brown', 'status' => 'on_leave']),
        Employee::factory()->create(['name' => 'Cara Clark', 'status' => 'inactive']),
    ]);

    $this->actingAs($user)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('employees/index')
            ->has('employees', 3)
            ->has('employees.0', fn (Assert $employee) => $employee
                ->where('id', $employees[0]->id)
                ->where('name', $employees[0]->name)
                ->where('email', $employees[0]->email)
                ->where('position', $employees[0]->position)
                ->where('department', $employees[0]->department)
                ->where('status', $employees[0]->status)
                ->etc()
            )
            ->where('stats.total', 3)
            ->where('stats.active', 1)
            ->where('stats.onLeave', 1)
            ->has('departments')
            ->has('employmentTypes')
            ->has('statuses')
            ->has('filters'),
        );
});

test('employees can be filtered by search, department, and status', function () {
    $user = User::factory()->create();

    $matching = Employee::factory()->create([
        'name' => 'Jane Doe',
        'email' => 'jane@acme.test',
        'department' => 'Engineering',
        'status' => 'active',
    ]);

    Employee::factory()->create([
        'name' => 'John Smith',
        'email' => 'john@acme.test',
        'department' => 'Engineering',
        'status' => 'active',
    ]);

    Employee::factory()->create([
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
            ->where('stats.total', 3),
        );
});

test('authenticated users can create an employee', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('employees.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'ADA@Example.com',
            'phone' => '+1 555 0100',
            'position' => 'Software Engineer',
            'department' => 'Engineering',
            'employment_type' => 'full-time',
            'status' => 'active',
            'hire_date' => '2024-06-01',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.index'));

    $employee = Employee::query()->sole();

    expect($employee->name)->toBe('Ada Lovelace');
    expect($employee->email)->toBe('ada@example.com');
    expect($employee->position)->toBe('Software Engineer');
    expect($employee->department)->toBe('Engineering');
    expect($employee->employment_type)->toBe('full-time');
    expect($employee->status)->toBe('active');
    expect($employee->hire_date?->format('Y-m-d'))->toBe('2024-06-01');
});

test('employee creation validates required fields and unique email', function () {
    $user = User::factory()->create();
    Employee::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($user)
        ->from(route('employees.index'))
        ->post(route('employees.store'), [
            'name' => '',
            'email' => 'taken@example.com',
            'position' => '',
            'department' => '',
            'employment_type' => 'invalid',
            'status' => 'invalid',
            'hire_date' => 'not-a-date',
        ])
        ->assertSessionHasErrors([
            'name',
            'email',
            'position',
            'department',
            'employment_type',
            'status',
            'hire_date',
        ])
        ->assertRedirect(route('employees.index'));

    expect(Employee::query()->count())->toBe(1);
});

test('authenticated users can update an employee', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create([
        'email' => 'before@example.com',
    ]);

    $this->actingAs($user)
        ->put(route('employees.update', $employee), [
            'name' => 'Updated Name',
            'email' => 'after@example.com',
            'phone' => '555-1234',
            'position' => 'Engineering Manager',
            'department' => 'Engineering',
            'employment_type' => 'part-time',
            'status' => 'on_leave',
            'hire_date' => '2022-01-15',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.index'));

    $employee->refresh();

    expect($employee->name)->toBe('Updated Name');
    expect($employee->email)->toBe('after@example.com');
    expect($employee->position)->toBe('Engineering Manager');
    expect($employee->employment_type)->toBe('part-time');
    expect($employee->status)->toBe('on_leave');
    expect($employee->hire_date?->format('Y-m-d'))->toBe('2022-01-15');
});

test('updating an employee keeps its own email valid', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create([
        'email' => 'same@example.com',
    ]);

    $this->actingAs($user)
        ->put(route('employees.update', $employee), [
            'name' => 'Same Email',
            'email' => 'same@example.com',
            'phone' => null,
            'position' => $employee->position,
            'department' => $employee->department,
            'employment_type' => $employee->employment_type,
            'status' => $employee->status,
            'hire_date' => null,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.index'));

    expect($employee->refresh()->name)->toBe('Same Email');
});

test('updating an employee cannot use another employee email', function () {
    $user = User::factory()->create();
    Employee::factory()->create(['email' => 'other@example.com']);
    $employee = Employee::factory()->create(['email' => 'mine@example.com']);

    $this->actingAs($user)
        ->from(route('employees.index'))
        ->put(route('employees.update', $employee), [
            'name' => $employee->name,
            'email' => 'other@example.com',
            'position' => $employee->position,
            'department' => $employee->department,
            'employment_type' => $employee->employment_type,
            'status' => $employee->status,
        ])
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('employees.index'));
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
