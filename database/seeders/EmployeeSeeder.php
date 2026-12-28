<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Seed the application's employees.
     */
    public function run(): void
    {
        if (Employee::query()->exists()) {
            return;
        }

        Employee::factory(24)->create();
    }
}
