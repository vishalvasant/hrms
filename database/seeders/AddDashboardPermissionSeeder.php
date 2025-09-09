<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class AddDashboardPermissionSeeder extends Seeder
{
    public function run()
    {
        // Create dashboard view permission if it doesn't exist
        $dashboardPermission = Permission::firstOrCreate(
            ['name' => 'dashboard.view'],
            ['guard_name' => 'web']
        );

        // Get all roles that should have dashboard access
        $roles = Role::whereIn('name', ['Super Admin', 'Admin', 'HR Manager'])->get();

        // Assign dashboard permission to each role
        foreach ($roles as $role) {
            // Add the permission if not already assigned using direct DB query
            $hasPermission = DB::table('role_has_permissions')
                ->where('role_id', $role->id)
                ->where('permission_id', $dashboardPermission->id)
                ->exists();
                
            if (!$hasPermission) {
                DB::table('role_has_permissions')->insert([
                    'permission_id' => $dashboardPermission->id,
                    'role_id' => $role->id
                ]);
            }
            
            // Also update the permissions JSON in the roles table
            $permissions = json_decode($role->permissions, true) ?? [];
            if (!in_array('dashboard.view', $permissions)) {
                $permissions[] = 'dashboard.view';
                DB::table('roles')
                    ->where('id', $role->id)
                    ->update(['permissions' => json_encode($permissions)]);
            }
        }

        // Clear the permission cache
        app()['cache']->forget('spatie.permission.cache');
        
        $this->command->info('Dashboard permission has been added and assigned to roles.');
    }
}
