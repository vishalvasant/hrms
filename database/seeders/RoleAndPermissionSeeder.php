<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RoleAndPermissionSeeder extends Seeder
{
    public function run()
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // Clear existing data
        if (Schema::hasTable('model_has_roles')) {
            DB::table('model_has_roles')->truncate();
        }
        
        if (Schema::hasTable('role_user')) {
            DB::table('role_user')->truncate();
        }
        
        if (Schema::hasTable('roles')) {
            DB::table('roles')->truncate();
        }

        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // Get all available permissions
        $allPermissions = config('permissions');

        // Group permissions by module
        $modules = collect($allPermissions)
            ->groupBy(fn($permission) => explode('.', $permission)[0]);

        // Create default roles
        $this->createSuperAdminRole($allPermissions);
        $this->createAdminRole($allPermissions);
        $this->createHRManagerRole($modules);
        $this->createEmployeeRole($modules);
    }

    private function createRole(string $name, string $description, array $permissions): void
    {
        Role::create([
            'name' => $name,
            'guard_name' => 'web',
            'permissions' => $permissions,
        ]);
    }

    private function createSuperAdminRole(array $permissions)
    {
        $this->createRole('Super Admin', 'System super administrator with full access', $permissions);
    }

    private function createAdminRole(array $permissions)
    {
        // Admin has all permissions except system maintenance
        $adminPermissions = array_filter($permissions, function($permission) {
            return !Str::startsWith($permission, 'system.');
        });

        $this->createRole('Admin', 'System administrator with full business access', $adminPermissions);
    }

    private function createHRManagerRole($modules)
    {
        $hrPermissions = [];
        $hrModules = ['employee', 'department', 'designation', 'attendance', 'leave', 'payroll', 'loan', 'award', 'expense'];

        foreach ($hrModules as $module) {
            if (isset($modules[$module])) {
                $hrPermissions = array_merge($hrPermissions, $modules[$module]->toArray());
            }
        }

        // Remove system permissions if any
        $hrPermissions = array_filter($hrPermissions, function($permission) {
            return !Str::startsWith($permission, 'system.');
        });

        $this->createRole('HR Manager', 'Human Resources Manager with full HR access', $hrPermissions);
    }

    private function createEmployeeRole($modules)
    {
        $employeePermissions = [
            // View own profile
            'employee.view_own',
            
            // View and mark own attendance
            'attendance.view_own',
            'attendance.mark_own',
            
            // View and apply for leaves
            'leave.view_own',
            'leave.create',
            
            // View own payroll
            'payroll.view_own',
            
            // View own loans
            'loan.view_own',
            'loan.create',
            
            // View own awards
            'award.view_own',
            
            // View own expenses
            'expense.view_own',
            'expense.create'
        ];

        $this->createRole('Employee', 'Regular employee with limited access', $employeePermissions);
    }
}
