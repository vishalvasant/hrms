<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Faker\Factory as Faker;

class GenerateTestDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-test-data 
                            {--count= : Number of test users to generate}
                            {--force : Force the operation to run when in production}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate test data for development and testing';

    /**
     * Faker instance.
     *
     * @var \Faker\Generator
     */
    protected $faker;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Check if we're in production
        if (app()->environment('production') && !$this->option('force')) {
            if (!$this->confirm('This will generate test data in production. Do you wish to continue?')) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        $this->faker = Faker::create();
        
        $count = (int) $this->option('count') ?: 10;
        
        $this->info("Generating {$count} test users...");
        
        // Create roles if they don't exist
        $this->createRoles();
        
        // Create test users
        $this->createTestUsers($count);
        
        // Create test settings if not exists
        $this->createTestSettings();
        
        $this->info('Test data generated successfully!');
        
        return 0;
    }
    
    /**
     * Create roles if they don't exist.
     */
    protected function createRoles()
    {
        $roles = [
            'Admin' => [
                'description' => 'Administrator with full access',
                'permissions' => Permission::all()->pluck('name')->toArray(),
            ],
            'HR Manager' => [
                'description' => 'Human Resources Manager',
                'permissions' => [
                    'view employees', 'create employees', 'edit employees', 'delete employees',
                    'view departments', 'manage departments',
                    'view designations', 'manage designations',
                    'view attendance', 'manage attendance',
                    'view leaves', 'manage leaves', 'approve leaves',
                    'view payroll', 'process payroll', 'manage payroll',
                    'view reports', 'generate reports',
                ],
            ],
            'Manager' => [
                'description' => 'Department Manager',
                'permissions' => [
                    'view employees',
                    'view departments',
                    'view designations',
                    'view attendance', 'manage attendance',
                    'view leaves', 'approve leaves',
                    'view reports',
                ],
            ],
            'Employee' => [
                'description' => 'Regular Employee',
                'permissions' => [
                    'view profile', 'update profile',
                    'view attendance', 'mark attendance',
                    'apply leaves', 'view leaves',
                    'view payslips',
                ],
            ],
            'Accountant' => [
                'description' => 'Finance and Accounting',
                'permissions' => [
                    'view payroll', 'process payroll', 'manage payroll',
                    'view reports', 'generate reports',
                    'view employees',
                ],
            ],
        ];
        
        $this->info('Creating roles and permissions...');
        
        $bar = $this->output->createProgressBar(count($roles));
        $bar->start();
        
        foreach ($roles as $roleName => $data) {
            // Create or update the role
            $role = Role::firstOrCreate(['name' => $roleName], [
                'guard_name' => 'web',
                'description' => $data['description'],
            ]);
            
            // Sync permissions
            $permissions = [];
            foreach ($data['permissions'] as $permissionName) {
                $permission = Permission::firstOrCreate(
                    ['name' => $permissionName],
                    ['guard_name' => 'web']
                );
                $permissions[] = $permission;
            }
            
            $role->syncPermissions($permissions);
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->info('\nRoles and permissions created successfully!');
    }
    
    /**
     * Create test users.
     *
     * @param int $count
     */
    protected function createTestUsers($count)
    {
        $roles = Role::all();
        $adminRole = $roles->where('name', 'Admin')->first();
        $employeeRole = $roles->where('name', 'Employee')->first();
        $hrRole = $roles->where('name', 'HR Manager')->first();
        $managerRole = $roles->where('name', 'Manager')->first();
        $accountantRole = $roles->where('name', 'Accountant')->first();
        
        $this->info('\nCreating test users...');
        
        $bar = $this->output->createProgressBar($count);
        $bar->start();
        
        // Create admin user if not exists
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );
        
        if (!$admin->hasRole('Admin')) {
            $admin->assignRole($adminRole);
        }
        
        // Create HR manager
        $hr = User::firstOrCreate(
            ['email' => 'hr@example.com'],
            [
                'name' => 'HR Manager',
                'username' => 'hr',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );
        
        if (!$hr->hasRole('HR Manager')) {
            $hr->assignRole($hrRole);
        }
        
        // Create manager
        $manager = User::firstOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Department Manager',
                'username' => 'manager',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );
        
        if (!$manager->hasRole('Manager')) {
            $manager->assignRole($managerRole);
        }
        
        // Create accountant
        $accountant = User::firstOrCreate(
            ['email' => 'accountant@example.com'],
            [
                'name' => 'Accountant',
                'username' => 'accountant',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );
        
        if (!$accountant->hasRole('Accountant')) {
            $accountant->assignRole($accountantRole);
        }
        
        // Create regular employees
        for ($i = 1; $i <= $count; $i++) {
            $user = User::create([
                'name' => $this->faker->name(),
                'email' => 'employee' . $i . '@example.com',
                'username' => 'employee' . $i,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'status' => $this->faker->randomElement(['active', 'inactive', 'suspended']),
                'phone' => $this->faker->phoneNumber(),
                'created_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            ]);
            
            $user->assignRole($employeeRole);
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->info('\nTest users created successfully!');
        
        // Display test credentials
        $this->info('\nTest Credentials:');
        $this->table(
            ['Role', 'Email', 'Password'],
            [
                ['Admin', 'admin@example.com', 'password'],
                ['HR Manager', 'hr@example.com', 'password'],
                ['Manager', 'manager@example.com', 'password'],
                ['Accountant', 'accountant@example.com', 'password'],
                ['Employee', 'employee1@example.com', 'password'],
            ]
        );
    }
    
    /**
     * Create test settings if they don't exist.
     */
    protected function createTestSettings()
    {
        $this->info('\nCreating test settings...');
        
        // Only create settings if they don't exist
        if (!Setting::exists()) {
            // Company settings
            setting([
                'company.name' => 'Shreeji HR',
                'company.email' => 'info@shreejihr.com',
                'company.phone' => '+91 1234567890',
                'company.address' => '123 Business St, City, Country',
                'company.website' => 'https://shreejihr.com',
                'company.logo' => 'images/logo.png',
                'company.favicon' => 'favicon.ico',
                'company.timezone' => 'Asia/Kolkata',
                'company.currency' => 'INR',
                'company.currency_symbol' => '₹',
                'company.date_format' => 'd-m-Y',
                'company.time_format' => 'H:i',
                'company.week_start' => 'monday',
            ]);
            
            // Employee settings
            setting([
                'employee.id_prefix' => 'EMP',
                'employee.id_length' => 5,
                'employee.default_password' => 'password',
                'employee.default_role' => 'Employee',
                'employee.default_status' => 'active',
                'employee.default_leave_days' => 12,
                'employee.default_probation_period' => 6, // months
            ]);
            
            // Attendance settings
            setting([
                'attendance.check_in_time' => '09:00',
                'attendance.check_out_time' => '18:00',
                'attendance.working_hours' => 8,
                'attendance.late_threshold' => 15, // minutes
                'attendance.early_leave_threshold' => 30, // minutes
                'attendance.overtime_start_after' => 8, // hours
                'attendance.weekend_days' => ['saturday', 'sunday'],
                'attendance.holidays' => [
                    '2025-01-01' => 'New Year\'s Day',
                    '2025-01-26' => 'Republic Day',
                    '2025-08-15' => 'Independence Day',
                    '2025-10-02' => 'Gandhi Jayanti',
                    '2025-12-25' => 'Christmas Day',
                ],
            ]);
            
            // Leave settings
            setting([
                'leave.year_start' => '01-04', // DD-MM
                'leave.year_end' => '31-03', // DD-MM
                'leave.carry_forward' => true,
                'leave.max_carry_forward' => 5,
                'leave.approval_required' => true,
                'leave.allow_half_day' => true,
                'leave.allow_encashment' => false,
            ]);
            
            // Notification settings
            setting([
                'notifications.email.enabled' => true,
                'notifications.email.from_address' => 'noreply@shreejihr.com',
                'notifications.email.from_name' => 'Shreeji HR',
                'notifications.sms.enabled' => false,
                'notifications.sms.provider' => 'twilio',
                'notifications.sms.from' => 'SHRJHR',
                'notifications.push.enabled' => true,
            ]);
            
            // File upload settings
            setting([
                'uploads.max_file_size' => 2048, // KB
                'uploads.allowed_mimes' => [
                    'jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
                ],
                'uploads.paths' => [
                    'profile_photos' => 'uploads/profile-photos',
                    'documents' => 'uploads/documents',
                    'attachments' => 'uploads/attachments',
                    'exports' => 'storage/exports',
                ],
            ]);
            
            // Backup settings
            setting([
                'backup.enabled' => true,
                'backup.frequency' => 'daily',
                'backup.keep_backups' => 7,
                'backup.path' => 'backups',
            ]);
            
            // Cache settings
            setting([
                'cache.enabled' => true,
                'cache.ttl' => 60, // minutes
            ]);
            
            $this->info('Test settings created successfully!');
        } else {
            $this->info('Settings already exist. Skipping...');
        }
    }
}
