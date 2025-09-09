<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin user
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@shreeji-hr.com',
            'password' => Hash::make('admin123'),
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);

        // HR Manager
        User::create([
            'name' => 'HR Manager',
            'email' => 'hr@shreeji-hr.com',
            'password' => Hash::make('hr123'),
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);

        // Sample Employee
        User::create([
            'name' => 'John Doe',
            'email' => 'john.doe@shreeji-hr.com',
            'password' => Hash::make('employee123'),
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);

        // Sample Employee 2
        User::create([
            'name' => 'Jane Smith',
            'email' => 'jane.smith@shreeji-hr.com',
            'password' => Hash::make('employee123'),
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);
    }
}
