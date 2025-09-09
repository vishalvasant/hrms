<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResetSuperAdminSeeder extends Seeder
{
    public function run()
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        
        // Clear existing data
        DB::table('model_has_permissions')->truncate();
        DB::table('model_has_roles')->truncate();
        DB::table('role_has_permissions')->truncate();
        DB::table('permissions')->truncate();
        
        // Don't truncate roles table as it contains the Super Admin role
        // Just remove all role-permission relationships
        DB::table('roles')->where('id', '>', 0)->update(['permissions' => '[]']);
        
        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // Create or update Super Admin user
        $user = User::updateOrCreate(
            ['email' => 'admin@shreejihr.com'],
            [
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => Hash::make('password'),
                'user_type' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
                'timezone' => 'Asia/Kolkata',
                'locale' => 'en',
            ]
        );

        // Get or create Super Admin role
        $role = Role::firstOrCreate(
            ['name' => 'Super Admin'],
            ['guard_name' => 'web']
        );

        // Define all permissions
        $permissions = [
            // Employee permissions
            'employee.view', 'employee.create', 'employee.edit', 'employee.delete', 'employee.view_own',
            
            // Department permissions
            'department.view', 'department.create', 'department.edit', 'department.delete',
            
            // Designation permissions
            'designation.view', 'designation.create', 'designation.edit', 'designation.delete',
            
            // Attendance permissions
            'attendance.view', 'attendance.mark', 'attendance.edit', 'attendance.view_own', 'attendance.mark_own',
            
            // Leave permissions
            'leave.view', 'leave.create', 'leave.approve', 'leave.reject', 'leave.view_own',
            
            // Payroll permissions
            'payroll.view', 'payroll.generate', 'payroll.approve', 'payroll.reject', 'payroll.view_own',
            
            // Loan permissions
            'loan.view', 'loan.create', 'loan.approve', 'loan.reject', 'loan.view_own',
            
            // Award permissions
            'award.view', 'award.create', 'award.edit', 'award.delete', 'award.view_own',
            
            // Expense permissions
            'expense.view', 'expense.create', 'expense.approve', 'expense.reject', 'expense.view_own',
            
            // Role & Permission management
            'role.view', 'role.create', 'role.edit', 'role.delete',
            'permission.view', 'permission.create', 'permission.edit', 'permission.delete',
            
            // System settings
            'system.settings', 'system.backup', 'system.maintenance'
        ];

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission],
                ['guard_name' => 'web']
            );
        }

        // Get all permission IDs
        $permissionIds = Permission::pluck('id')->toArray();
        
        // Assign all permissions to Super Admin role using direct DB query
        $rolePermissions = [];
        foreach ($permissionIds as $permissionId) {
            $rolePermissions[] = [
                'permission_id' => $permissionId,
                'role_id' => $role->id
            ];
        }
        
        // Insert all role-permission relationships
        if (!empty($rolePermissions)) {
            DB::table('role_has_permissions')->insert($rolePermissions);
        }
        
        // Assign Super Admin role to user using direct DB query
        DB::table('model_has_roles')->insert([
            'role_id' => $role->id,
            'model_type' => 'App\\Models\\User',
            'model_id' => $user->id
        ]);
        
        // Update the permissions JSON in the roles table
        DB::table('roles')
            ->where('id', $role->id)
            ->update(['permissions' => json_encode($permissions)]);

        // Clear the permission cache
        app()['cache']->forget('spatie.permission.cache');
        
        $this->command->info('Super Admin role and permissions have been reset successfully.');
    }
}
