<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class SampleDataSeeder extends Seeder
{
    public function run()
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Get all tables in the database
        $tables = DB::select('SHOW TABLES');
        $tables = array_map('current', $tables);
        
        // Skip these tables as they are managed by Laravel
        $skipTables = [
            'migrations', 'password_reset_tokens', 'personal_access_tokens',
            'failed_jobs', 'password_resets', 'sessions', 'cache', 'cache_locks',
            'jobs', 'job_batches', 'notifications'
        ];
        
        // Clear existing data from all tables except the ones we want to skip
        foreach ($tables as $table) {
            if (!in_array($table, $skipTables)) {
                try {
                    DB::table($table)->truncate();
                } catch (\Exception $e) {
                    // If truncate fails (e.g., due to foreign key constraints), delete all records
                    DB::table($table)->delete();
                }
            }
        }

        // 1. Insert Departments and get their IDs
        $departments = [
            ['name' => 'Human Resources', 'description' => 'Handles recruitment, employee relations, and benefits'],
            ['name' => 'Information Technology', 'description' => 'Manages technology infrastructure and support'],
            ['name' => 'Finance', 'description' => 'Handles accounting, budgeting, and financial planning'],
            ['name' => 'Marketing', 'description' => 'Manages brand, advertising, and market research'],
            ['name' => 'Sales', 'description' => 'Handles customer acquisition and revenue generation'],
            ['name' => 'Operations', 'description' => 'Oversees daily business activities and processes']
        ];
        
        // Insert departments one by one and store their IDs
        $departmentIds = [];
        foreach ($departments as $dept) {
            $id = DB::table('departments')->insertGetId($dept);
            $departmentIds[$dept['name']] = $id;
        }

        // 2. Insert Designations using the department IDs
        $designations = [
            ['title' => 'HR Manager', 'description' => 'HR Department Head', 'department_id' => $departmentIds['Human Resources'], 'min_salary' => 50000, 'max_salary' => 80000, 'is_active' => 1],
            ['title' => 'HR Executive', 'description' => 'HR Team Member', 'department_id' => $departmentIds['Human Resources'], 'min_salary' => 30000, 'max_salary' => 50000, 'is_active' => 1],
            ['title' => 'IT Manager', 'description' => 'IT Department Head', 'department_id' => $departmentIds['Information Technology'], 'min_salary' => 70000, 'max_salary' => 100000, 'is_active' => 1],
            ['title' => 'Senior Developer', 'description' => 'Senior Software Developer', 'department_id' => $departmentIds['Information Technology'], 'min_salary' => 60000, 'max_salary' => 90000, 'is_active' => 1],
            ['title' => 'Junior Developer', 'description' => 'Junior Software Developer', 'department_id' => $departmentIds['Information Technology'], 'min_salary' => 40000, 'max_salary' => 60000, 'is_active' => 1],
            ['title' => 'Finance Manager', 'description' => 'Finance Department Head', 'department_id' => $departmentIds['Finance'], 'min_salary' => 60000, 'max_salary' => 90000, 'is_active' => 1],
            ['title' => 'Accountant', 'description' => 'Finance Team Member', 'department_id' => $departmentIds['Finance'], 'min_salary' => 35000, 'max_salary' => 55000, 'is_active' => 1],
            ['title' => 'Marketing Manager', 'description' => 'Marketing Department Head', 'department_id' => $departmentIds['Marketing'], 'min_salary' => 55000, 'max_salary' => 85000, 'is_active' => 1],
            ['title' => 'Sales Executive', 'description' => 'Sales Team Member', 'department_id' => $departmentIds['Sales'], 'min_salary' => 30000, 'max_salary' => 50000, 'is_active' => 1],
            ['title' => 'Operations Manager', 'description' => 'Operations Department Head', 'department_id' => $departmentIds['Operations'], 'min_salary' => 60000, 'max_salary' => 90000, 'is_active' => 1],
        ];
        DB::table('designations')->insert($designations);

        // 3. Insert Roles
        $roles = [
            ['name' => 'Super Admin', 'guard_name' => 'web'],
            ['name' => 'Admin', 'guard_name' => 'web'],
            ['name' => 'HR', 'guard_name' => 'web'],
            ['name' => 'Manager', 'guard_name' => 'web'],
            ['name' => 'Employee', 'guard_name' => 'web'],
        ];
        DB::table('roles')->insert($roles);

        // 4. Insert Permissions
        $permissions = [
            ['name' => 'dashboard.view', 'guard_name' => 'web'],
            ['name' => 'employee.view', 'guard_name' => 'web'],
            ['name' => 'employee.create', 'guard_name' => 'web'],
            ['name' => 'employee.edit', 'guard_name' => 'web'],
            ['name' => 'employee.delete', 'guard_name' => 'web'],
            ['name' => 'attendance.view', 'guard_name' => 'web'],
            ['name' => 'attendance.create', 'guard_name' => 'web'],
            ['name' => 'leave.view', 'guard_name' => 'web'],
            ['name' => 'leave.approve', 'guard_name' => 'web'],
            ['name' => 'payroll.view', 'guard_name' => 'web'],
            ['name' => 'payroll.generate', 'guard_name' => 'web'],
            ['name' => 'settings.manage', 'guard_name' => 'web'],
        ];
        DB::table('permissions')->insert($permissions);

        // 5. Assign all permissions to Super Admin role
        $permissions = DB::table('permissions')->pluck('id');
        foreach ($permissions as $permissionId) {
            DB::table('role_has_permissions')->insert([
                'permission_id' => $permissionId,
                'role_id' => 1, // Super Admin
            ]);
        }

        // 6. Create Admin User
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Assign Super Admin role to admin user
        DB::table('model_has_roles')->insert([
            'role_id' => 1, // Super Admin
            'model_type' => 'App\Models\User',
            'model_id' => $adminId,
        ]);

        // 7. Create sample employees
        $employees = [
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'email' => 'admin@example.com',
                'employee_id' => 'EMP0001',
                'department_id' => $departmentIds['Human Resources'],
                'designation_id' => 1, // HR Manager
                'joining_date' => '2023-01-01',
                'date_of_birth' => '1990-01-01',
                'gender' => 'male',
                'phone' => '9876543210',
                'basic_salary' => 80000,
                'gross_salary' => 95000,
                'status_id' => 1, // Assuming 1 is active status
                'is_active' => 1,
                'password' => Hash::make('password'),
                'user_id' => 1, // Super Admin
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john.doe@example.com',
                'employee_id' => 'EMP0002',
                'department_id' => $departmentIds['Information Technology'],
                'designation_id' => 4, // Senior Developer
                'joining_date' => '2023-02-15',
                'date_of_birth' => '1992-05-15',
                'gender' => 'male',
                'phone' => '9876543211',
                'basic_salary' => 60000,
                'gross_salary' => 72000,
                'status_id' => 1, // Assuming 1 is active status
                'is_active' => 1,
                'password' => Hash::make('password'),
                'user_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'email' => 'jane.smith@example.com',
                'employee_id' => 'EMP0003',
                'department_id' => $departmentIds['Finance'],
                'designation_id' => 7, // Accountant
                'joining_date' => '2023-03-10',
                'date_of_birth' => '1991-08-20',
                'gender' => 'female',
                'phone' => '9876543212',
                'basic_salary' => 55000,
                'gross_salary' => 65000,
                'status_id' => 1, // Assuming 1 is active status
                'is_active' => 1,
                'password' => Hash::make('password'),
                'user_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];
        DB::table('employees')->insert($employees);

        // 8. Create sample attendance records
        $attendances = [];
        $employees = DB::table('employees')->get();
        $startDate = now()->subDays(30);
        
        foreach ($employees as $employee) {
            for ($i = 0; $i < 30; $i++) {
                $date = $startDate->copy()->addDays($i);
                $isWeekend = $date->isWeekend();
                $isPresent = !$isWeekend && mt_rand(0, 10) > 1; // 90% chance of being present on weekdays
                
                if ($isPresent) {
                    $checkIn = $date->copy()->setTime(9, 0)->addMinutes(mt_rand(0, 60)); // 9:00-10:00 AM
                    $checkOut = $checkIn->copy()->addHours(9); // 9 hours later
                    
                    $attendances[] = [
                        'employee_id' => $employee->id,
                        'date' => $date->format('Y-m-d'),
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'status' => 'present',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }
        // 9. First, create leave types if they don't exist
        $leaveTypes = [
            [
                'name' => 'Sick Leave', 
                'short_name' => 'SL', 
                'description' => 'Leave for health reasons', 
                'type' => 'sick', 
                'days_allowed' => 12, 
                'is_carry_forward' => 0, 
                'max_carry_forward_days' => 0, 
                'requires_approval' => 1, 
                'is_active' => 1,
                'created_at' => now(), 
                'updated_at' => now()
            ],
            [
                'name' => 'Casual Leave', 
                'short_name' => 'CL', 
                'description' => 'Casual leave for personal reasons', 
                'type' => 'casual', 
                'days_allowed' => 12, 
                'is_carry_forward' => 0, 
                'max_carry_forward_days' => 6, 
                'requires_approval' => 1, 
                'is_active' => 1,
                'created_at' => now(), 
                'updated_at' => now()
            ],
            [
                'name' => 'Earned Leave', 
                'short_name' => 'EL', 
                'description' => 'Earned leave', 
                'type' => 'paid', 
                'days_allowed' => 15, 
                'is_carry_forward' => 1, 
                'max_carry_forward_days' => 30, 
                'requires_approval' => 1, 
                'is_active' => 1,
                'created_at' => now(), 
                'updated_at' => now()
            ],
        ];
        
        // Insert leave types and get their IDs
        $leaveTypeIds = [];
        foreach ($leaveTypes as $type) {
            $id = DB::table('leave_types')->insertGetId($type);
            $leaveTypeIds[] = $id;
        }
        
        // 10. Create sample leave requests
        $statuses = ['pending', 'approved', 'rejected', 'cancelled'];
        $employees = DB::table('employees')->get();
        
        foreach ($employees as $employee) {
            for ($i = 0; $i < 3; $i++) {
                $startDate = now()->copy()->addDays(rand(1, 30));
                $endDate = $startDate->copy()->addDays(rand(1, 5));
                $days = $startDate->diffInDays($endDate) + 1;
                $isHalfDay = (rand(0, 1) == 1);
                $halfDayType = $isHalfDay ? (rand(0, 1) ? 'first_half' : 'second_half') : null;
                
                DB::table('leaves')->insert([
                    'employee_id' => $employee->id,
                    'leave_type_id' => $leaveTypeIds[array_rand($leaveTypeIds)],
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'days' => $isHalfDay ? 0.5 : $days,
                    'reason' => 'Sample leave reason for ' . $employee->first_name . ($isHalfDay ? ' (Half day)' : ''),
                    'status' => $statuses[array_rand($statuses)],
                    'is_half_day' => $isHalfDay ? 1 : 0,
                    'half_day_type' => $halfDayType,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 11. Awards functionality is currently disabled as the schema doesn't match our expectations
        // We'll need to implement this after reviewing the awards module structure
        
        // Create sample award types (not assigned to employees yet)
        $awardTypes = [
            [
                'name' => 'Employee of the Month',
                'description' => 'Awarded to the top performing employee each month',
                'award_icon' => 'trophy',
                'points_required' => 1000.00,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Best Team Player',
                'description' => 'Awarded for excellent teamwork and collaboration',
                'award_icon' => 'users',
                'points_required' => 800.00,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Innovation Award',
                'description' => 'Awarded for innovative ideas and solutions',
                'award_icon' => 'lightbulb',
                'points_required' => 1200.00,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ];
        
        DB::table('awards')->insert($awardTypes);

        // 12. Trainings functionality is currently disabled as the table doesn't exist
        // We'll need to implement this after setting up the trainings module
        
        // Sample code for future implementation:
        /*
        $trainings = [
            ['name' => 'Leadership Skills', 'description' => 'Enhancing leadership capabilities'],
            ['name' => 'Technical Training', 'description' => 'Advanced technical skills development'],
            ['name' => 'Communication Skills', 'description' => 'Improving workplace communication'],
            ['name' => 'Project Management', 'description' => 'Agile and Scrum methodologies'],
        ];
        
        // Implementation would go here after migrations are in place
        */
        
        $settings = [
            ['key' => 'company_name', 'value' => 'Shreeji HR Solutions', 'type' => 'text'],
            ['key' => 'company_logo', 'value' => 'logo.png', 'type' => 'file'],
            ['key' => 'time_zone', 'value' => 'Asia/Kolkata', 'type' => 'select'],
            ['key' => 'date_format', 'value' => 'd-m-Y', 'type' => 'select'],
            ['key' => 'time_format', 'value' => 'h:i A', 'type' => 'select'],
            ['key' => 'default_currency', 'value' => 'INR', 'type' => 'select'],
            ['key' => 'leave_balance_casual', 'value' => '12', 'type' => 'number'],
            ['key' => 'leave_balance_sick', 'value' => '10', 'type' => 'number'],
            ['key' => 'leave_balance_annual', 'value' => '15', 'type' => 'number'],
        ];
        
        DB::table('settings')->insert($settings);

        $this->command->info('Sample data seeded successfully!');
    }
}
