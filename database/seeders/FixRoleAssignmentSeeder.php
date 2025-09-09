<?php

namespace Database\Seeders;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FixRoleAssignmentSeeder extends Seeder
{
    public function run()
    {
        // Find the Super Admin user
        $admin = User::where('email', 'admin@shreejihr.com')->first();
        
        if ($admin) {
            // Remove all existing role assignments
            DB::table('model_has_roles')->where('model_id', $admin->id)->delete();
            
            // Get the Super Admin role
            $superAdminRole = Role::where('name', 'Super Admin')->first();
            
            if ($superAdminRole) {
                // Assign the Super Admin role
                $admin->assignRole($superAdminRole);
                
                $this->command->info('Successfully assigned Super Admin role to admin@shreejihr.com');
                
                // Verify the role assignment
                $this->command->info('Verifying role assignment...');
                $this->command->info('User roles: ' . json_encode($admin->getRoleNames()));
                $this->command->info('Is Super Admin: ' . ($admin->hasRole('Super Admin') ? 'Yes' : 'No'));
            } else {
                $this->command->error('Super Admin role not found!');
            }
        } else {
            $this->command->error('Admin user not found!');
        }
    }
}
