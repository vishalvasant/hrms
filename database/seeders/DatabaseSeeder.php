<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Disable foreign key checks to avoid constraint issues
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // Clear existing data
        $this->truncateTables();

        // Enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // Run seeders
        $this->call([
            RoleAndPermissionSeeder::class,
            AdminUserSeeder::class,
            UserSeeder::class,
            ActivityLogTableSeeder::class,
            SampleDataSeeder::class, // Add sample data for all modules
            DepartmentSeeder::class,
        ]);
    }

    /**
     * Truncate all tables except migrations
     */
    protected function truncateTables(): void
    {
        $tables = [
            'users',
            'roles',
            'permissions',
            'model_has_roles',
            'model_has_permissions',
            'role_has_permissions',
            'departments',
            'designations',
            'employee_statuses',
            'shifts',
            'leave_types',
            'awards',
            'loan_types',
            'employees',
            'leaves',
            'leave_balances',
            'attendances',
            'employee_awards',
            'loans',
            'loan_repayments',
            'payrolls',
            'payroll_items',
            'reward_points',
        ];

        foreach ($tables as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)) {
                DB::table($table)->truncate();
            }
        }
    }
}
