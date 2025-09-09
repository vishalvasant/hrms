<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:install 
                            {--force : Force the operation to run when in production}
                            {--no-seed : Skip running database seeders}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install the application and set up the initial admin user';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->welcomeMessage();
        
        // Check if we should force the installation
        if (app()->environment('production') && !$this->option('force')) {
            if (!$this->confirm('This will install the application in production mode. Do you wish to continue?')) {
                $this->info('Installation cancelled.');
                return 0;
            }
        }
        
        // Check if the application is already installed
        if ($this->isAlreadyInstalled() && !$this->option('force')) {
            $this->error('The application is already installed. Use --force to reinstall.');
            return 1;
        }
        
        // Run the installation steps
        try {
            $this->info('Starting installation...');
            
            // Publish vendor assets
            $this->call('vendor:publish', ['--tag' => 'laravel-assets', '--force' => true]);
            
            // Generate application key
            $this->call('key:generate');
            
            // Run migrations
            $this->info('Running migrations...');
            $this->call('migrate', ['--force' => true]);
            
            // Run seeders if not disabled
            if (!$this->option('no-seed')) {
                $this->info('Seeding database...');
                $this->call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
            }
            
            // Create admin user if not exists
            $this->createAdminUser();
            
            // Set application settings
            $this->setApplicationSettings();
            
            // Generate storage link
            $this->call('storage:link');
            
            // Clear caches
            $this->clearCaches();
            
            $this->info('');
            $this->info('========================================');
            $this->info('  Application installed successfully!');
            $this->info('  Visit: ' . url('/'));
            $this->info('  Admin Email: ' . $this->getAdminEmail());
            $this->info('  Admin Password: (the one you just created)');
            $this->info('========================================');
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Installation failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }
    
    /**
     * Display the welcome message.
     */
    protected function welcomeMessage()
    {
        $this->info('========================================');
        $this->info('  Shreeji HR - Installation Wizard');
        $this->info('  Version: 1.0.0');
        $this->info('  Environment: ' . app()->environment());
        $this->info('  URL: ' . url('/'));
        $this->info('========================================');
        $this->info('');
    }
    
    /**
     * Check if the application is already installed.
     *
     * @return bool
     */
    protected function isAlreadyInstalled()
    {
        try {
            // Check if users table exists and has at least one admin user
            if (\Schema::hasTable('users')) {
                return User::role('Admin')->exists();
            }
            return false;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Create the initial admin user.
     */
    protected function createAdminUser()
    {
        $this->info('Creating admin user...');
        
        // Check if admin user already exists
        if (User::role('Admin')->exists()) {
            $this->info('Admin user already exists. Skipping...');
            return;
        }
        
        // Ask for admin details
        $name = $this->ask('Admin Name', 'Admin');
        $email = $this->ask('Admin Email', 'admin@example.com');
        $password = $this->secret('Admin Password (min: 8 characters)');
        
        // Validate password
        while (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters long.');
            $password = $this->secret('Admin Password (min: 8 characters)');
        }
        
        // Create admin user
        $admin = User::create([
            'name' => $name,
            'email' => $email,
            'username' => 'admin',
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'status' => 'active',
        ]);
        
        // Assign admin role
        $admin->assignRole('Admin');
        
        $this->info('Admin user created successfully!');
    }
    
    /**
     * Set application settings.
     */
    protected function setApplicationSettings()
    {
        $this->info('Setting up application settings...');
        
        // Ask for company details
        $companyName = $this->ask('Company Name', 'Shreeji HR');
        $companyEmail = $this->ask('Company Email', 'info@example.com');
        $companyPhone = $this->ask('Company Phone', '+91 1234567890');
        $companyAddress = $this->ask('Company Address', '123 Business St, City, Country');
        $timezone = $this->anticipate('Timezone', \DateTimeZone::listIdentifiers(), 'Asia/Kolkata');
        $currency = $this->ask('Currency Code', 'INR');
        $currencySymbol = $this->ask('Currency Symbol', '₹');
        $dateFormat = $this->choice('Date Format', [
            'd-m-Y' => 'DD-MM-YYYY',
            'm-d-Y' => 'MM-DD-YYYY',
            'Y-m-d' => 'YYYY-MM-DD',
            'd/m/Y' => 'DD/MM/YYYY',
            'm/d/Y' => 'MM/DD/YYYY',
            'Y/m/d' => 'YYYY/MM/DD',
        ], 'd-m-Y');
        
        // Set application settings
        setting([
            'company.name' => $companyName,
            'company.email' => $companyEmail,
            'company.phone' => $companyPhone,
            'company.address' => $companyAddress,
            'company.timezone' => $timezone,
            'company.currency' => $currency,
            'company.currency_symbol' => $currencySymbol,
            'company.date_format' => $dateFormat,
            'app.name' => $companyName . ' HR',
            'app.locale' => 'en',
            'app.timezone' => $timezone,
            'app.url' => url('/'),
        ]);
        
        // Set default settings
        $this->setDefaultSettings();
        
        $this->info('Application settings configured successfully!');
    }
    
    /**
     * Set default application settings.
     */
    protected function setDefaultSettings()
    {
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
            'attendance.holidays' => [],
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
            'notifications.email.from_address' => 'noreply@example.com',
            'notifications.email.from_name' => setting('company.name', 'Shreeji HR'),
            'notifications.sms.enabled' => false,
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
    }
    
    /**
     * Get the admin email address.
     *
     * @return string
     */
    protected function getAdminEmail()
    {
        $admin = User::role('Admin')->first();
        return $admin ? $admin->email : 'admin@example.com';
    }
    
    /**
     * Clear application caches.
     */
    protected function clearCaches()
    {
        $this->info('Clearing caches...');
        
        $this->call('cache:clear');
        $this->call('config:clear');
        $this->call('route:clear');
        $this->call('view:clear');
        $this->call('permission:cache-reset');
        
        // Clear settings cache if the setting model exists
        if (class_exists(Setting::class)) {
            try {
                app('settings')->clearCache();
            } catch (\Exception $e) {
                // Ignore errors if settings table doesn't exist yet
            }
        }
    }
}
