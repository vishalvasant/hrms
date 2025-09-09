<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Department;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create departments
        Department::create([
            'name' => 'Human Resources',
            'description' => 'Human Resources Management Department',
            'is_active' => true
        ]);

        Department::create([
            'name' => 'Accounts',
            'description' => 'Accounts and Finance Department',
            'is_active' => true
        ]);

        Department::create([
            'name' => 'Operations',
            'description' => 'Operations Management Department',
            'is_active' => true
        ]);

        Department::create([
            'name' => 'IT',
            'description' => 'Information Technology Department',
            'is_active' => true
        ]);
    }
}
