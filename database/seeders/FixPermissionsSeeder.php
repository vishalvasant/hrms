<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class FixPermissionsSeeder extends Seeder
{
    public function run()
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        
        // Clear existing permissions and role-permission relationships
        DB::table('model_has_permissions')->truncate();
        DB::table('role_has_permissions')->truncate();
        DB::table('permissions')->truncate();
        
        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        
        // Define all permissions
        $permissions = [
            // Employee permissions
            'employee.view', 'employee.create', 'employee.edit', 'employee.delete',
            'employee.view_own',
            
            // Department permissions
            'department.view', 'department.create', 'department.edit', 'department.delete',
            
            // Designation permissions
            'designation.view', 'designation.create', 'designation.edit', 'designation.delete',
            
            // Attendance permissions
            'attendance.view', 'attendance.mark', 'attendance.edit',
            'attendance.view_own', 'attendance.mark_own',
            
            // Leave permissions
            'leave.view', 'leave.create', 'leave.approve', 'leave.reject',
            'leave.view_own',
            
            // Payroll permissions
            'payroll.view', 'payroll.generate', 'payroll.approve', 'payroll.reject',
            'payroll.view_own',
            
            // Loan permissions
            'loan.view', 'loan.create', 'loan.approve', 'loan.reject',
            'loan.view_own',
            
            // Award permissions
            'award.view', 'award.create', 'award.edit', 'award.delete',
            'award.view_own',
            
            // Expense permissions
            'expense.view', 'expense.create', 'expense.approve', 'expense.reject',
            'expense.view_own',
            
            // Role & Permission management
            'role.view', 'role.create', 'role.edit', 'role.delete',
            'permission.view', 'permission.create', 'permission.edit', 'permission.delete',
            
            // System settings
            'system.settings', 'system.backup', 'system.maintenance'
        ];
        
        // Create permissions
        foreach ($permissions as $permission) {
            Permission::create([
                'name' => $permission,
                'guard_name' => 'web'
            ]);
        }
        
        // Get the Super Admin role
        $superAdminRole = Role::find(1);
        if ($superAdminRole) {
            // Update the permissions JSON in the roles table
            $superAdminRole->permissions = json_encode($permissions);
            $superAdminRole->save();
            
            // Assign all permissions to Super Admin using raw SQL
            $permissionIds = DB::table('permissions')->pluck('id');
            $rolePermissions = [];
            
            foreach ($permissionIds as $permissionId) {
                $rolePermissions[] = [
                    'permission_id' => $permissionId,
                    'role_id' => $superAdminRole->id
                ];
            }
            
            // Insert all role-permission relationships
            if (!empty($rolePermissions)) {
                DB::table('role_has_permissions')->insert($rolePermissions);
            }
            
            $this->command->info('Assigned all permissions to Super Admin role');
        }
        
        // Clear the permission cache
        app()['cache']->forget('spatie.permission.cache');
        
        $this->command->info('Permissions have been reset and assigned successfully.');
    }
}
