<?php

namespace Database\Seeders;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        // Check if admin user already exists
        $admin = User::where('email', 'admin@shreejihr.com')->first();
        
        // Create or get Super Admin role
        $superAdminRole = Role::firstOrCreate(
            ['name' => 'Super Admin'],
            ['guard_name' => 'web']
        );

        if (!$admin) {
            // Create admin user
            $admin = User::create([
                'name' => 'Super Admin',
                'email' => 'admin@shreejihr.com',
                'username' => 'superadmin',
                'password' => Hash::make('password'), // Change this in production
                'user_type' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
                'timezone' => 'Asia/Kolkata',
                'locale' => 'en',
            ]);

            $this->command->info('Super Admin user created successfully!');
        } else {
            $this->command->info('Super Admin user already exists.');
        }

        // Assign Super Admin role to the user
        $admin->syncRoles([$superAdminRole]);
        $this->command->info('Super Admin role assigned to the user.');
        $this->command->warn('Please change the default password after first login!');
    }
}
