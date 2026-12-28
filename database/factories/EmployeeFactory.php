<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hireDate = fake()->dateTimeBetween('-10 years', 'now');

        return [
            'name' => fake()->name(),
            'employee_code' => sprintf(
                'HMC-L-%d-%04d',
                (int) $hireDate->format('Y'),
                fake()->unique()->numberBetween(1, 9999),
            ),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->unique()->numerify('09##-###-####'),
            'department' => fake()->randomElement([
                'Executives',
                'Refinery',
                'Mines Operations',
                'Supply Chain & Logistics',
                'Finance',
                'Human Resources',
            ]),
            'position' => fake()->jobTitle(),
            'engagement_type' => fake()->randomElement(Employee::engagementTypes()),
            'employment_type' => Employee::EMPLOYMENT_FULL_TIME,
            'hire_date' => $hireDate->format('Y-m-d'),
            'birth_date' => fake()->dateTimeBetween('-55 years', '-22 years')->format('Y-m-d'),
            'status' => Employee::STATUS_ACTIVE,
            'supervisor_id' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => Employee::STATUS_ACTIVE,
        ]);
    }

    public function onLeave(): static
    {
        return $this->state(fn (): array => [
            'status' => Employee::STATUS_ON_LEAVE,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => Employee::STATUS_INACTIVE,
        ]);
    }

    public function directHire(): static
    {
        return $this->state(fn (): array => [
            'engagement_type' => Employee::ENGAGEMENT_DIRECT_HIRE,
        ]);
    }

    public function agency(): static
    {
        return $this->state(fn (): array => [
            'engagement_type' => Employee::ENGAGEMENT_AGENCY,
        ]);
    }

    public function fullTime(): static
    {
        return $this->state(fn (): array => [
            'employment_type' => Employee::EMPLOYMENT_FULL_TIME,
        ]);
    }

    public function contract(): static
    {
        return $this->state(fn (): array => [
            'employment_type' => Employee::EMPLOYMENT_CONTRACT,
        ]);
    }

    public function partTime(): static
    {
        return $this->state(fn (): array => [
            'employment_type' => Employee::EMPLOYMENT_PART_TIME,
        ]);
    }

    public function intern(): static
    {
        return $this->state(fn (): array => [
            'employment_type' => Employee::EMPLOYMENT_INTERN,
        ]);
    }

    public function supervisedBy(Employee $supervisor): static
    {
        return $this->state(fn (): array => [
            'supervisor_id' => $supervisor->id,
        ]);
    }

    public function withoutSupervisor(): static
    {
        return $this->state(fn (): array => [
            'supervisor_id' => null,
        ]);
    }

    public function newHire(): static
    {
        return $this->state(fn (): array => [
            'hire_date' => now()->subDays(7)->toDateString(),
        ]);
    }

    public function retirementEligible(): static
    {
        return $this->state(fn (): array => [
            'birth_date' => now()->subYears(59)->toDateString(),
        ]);
    }

    public function dueForRegularization(): static
    {
        return $this->state(fn (): array => [
            'employment_type' => Employee::EMPLOYMENT_CONTRACT,
            'hire_date' => now()->subMonths(6)->toDateString(),
        ]);
    }

    public function incompleteData(): static
    {
        return $this->state(fn (): array => [
            'department' => null,
            'position' => '   ',
            'employment_type' => null,
        ]);
    }

    public function duplicateOf(Employee $employee): static
    {
        return $this->state(fn (): array => [
            'name' => mb_strtoupper($employee->name),
            'birth_date' => $employee->birth_date?->toDateString(),
            'phone' => null,
            'email' => null,
        ]);
    }

    public function samePhoneAs(Employee $employee): static
    {
        return $this->state(fn (): array => [
            'phone' => $employee->phone,
        ]);
    }
}
