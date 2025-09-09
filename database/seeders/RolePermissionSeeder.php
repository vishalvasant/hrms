<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeStatus;
use App\Models\Shift;
use App\Models\LeaveType;
use App\Models\Award;
use App\Models\LoanType;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class RolePermissionSeeder extends Seeder
{
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // Dashboard
            'view_dashboard',

            // Employee Management
            'view_employees', 'create_employees', 'edit_employees', 'delete_employees', 'export_employees',
            
            // Department Management
            'view_departments', 'create_departments', 'edit_departments', 'delete_departments',
            
            // Designation Management
            'view_designations', 'create_designations', 'edit_designations', 'delete_designations',
            
            // Attendance Management
            'view_attendance', 'create_attendance', 'edit_attendance', 'delete_attendance', 'import_attendance',
            
            // Leave Management
            'view_leaves', 'create_leaves', 'edit_leaves', 'approve_leaves', 'reject_leaves',
            
            // Payroll Management
            'view_payroll', 'create_payroll', 'process_payroll', 'approve_payroll', 'pay_payroll',
            
            // Loan Management
            'view_loans', 'create_loans', 'approve_loans', 'reject_loans', 'process_loan_payments',
            
            // Awards & Recognition
            'view_awards', 'create_awards', 'edit_awards', 'delete_awards',
            
            // Settings
            'manage_settings', 'manage_roles', 'manage_permissions', 'manage_email_templates',
            
            // Reports
            'view_reports', 'export_reports',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create roles and assign permissions
        $adminRole = Role::create(['name' => 'Admin', 'display_name' => 'Administrator', 'description' => 'Has full access to all features']);
        $hrRole = Role::create(['name' => 'HR', 'display_name' => 'HR Manager', 'description' => 'Manages HR operations']);
        $managerRole = Role::create(['name' => 'Manager', 'display_name' => 'Department Manager', 'description' => 'Manages department employees']);
        $employeeRole = Role::create(['name' => 'Employee', 'display_name' => 'Employee', 'description' => 'Regular employee']);
        $accountantRole = Role::create(['name' => 'Accountant', 'display_name' => 'Accountant', 'description' => 'Manages financial operations']);

        // Assign all permissions to admin
        $adminRole->givePermissionTo(Permission::all());

        // Assign permissions to HR role
        $hrPermissions = [
            'view_dashboard',
            'view_employees', 'create_employees', 'edit_employees', 'export_employees',
            'view_departments', 'create_departments', 'edit_departments',
            'view_designations', 'create_designations', 'edit_designations',
            'view_attendance', 'create_attendance', 'edit_attendance', 'import_attendance',
            'view_leaves', 'create_leaves', 'edit_leaves', 'approve_leaves', 'reject_leaves',
            'view_awards', 'create_awards', 'edit_awards',
        ];
        $hrRole->givePermissionTo($hrPermissions);

        // Assign permissions to Manager role
        $managerPermissions = [
            'view_dashboard',
            'view_employees',
            'view_attendance', 'create_attendance',
            'view_leaves', 'approve_leaves', 'reject_leaves',
            'view_awards',
        ];
        $managerRole->givePermissionTo($managerPermissions);

        // Assign permissions to Accountant role
        $accountantPermissions = [
            'view_dashboard',
            'view_payroll', 'process_payroll', 'pay_payroll',
            'view_loans', 'approve_loans', 'process_loan_payments',
            'view_reports', 'export_reports',
        ];
        $accountantRole->givePermissionTo($accountantPermissions);

        // Create admin user
        $adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@shreejihr.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $adminUser->assignRole($adminRole);

        // Create HR user
        $hrUser = User::create([
            'name' => 'HR Manager',
            'email' => 'hr@shreejihr.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $hrUser->assignRole($hrRole);

        // Create sample departments
        $departments = [
            ['name' => 'Human Resources', 'is_active' => true],
            ['name' => 'Information Technology', 'is_active' => true],
            ['name' => 'Finance', 'is_active' => true],
            ['name' => 'Marketing', 'is_active' => true],
            ['name' => 'Operations', 'is_active' => true],
        ];

        foreach ($departments as $dept) {
            Department::create($dept);
        }

        // Create sample designations
        $designations = [
            ['title' => 'HR Manager', 'department_id' => 1, 'is_active' => true],
            ['title' => 'HR Executive', 'department_id' => 1, 'is_active' => true],
            ['title' => 'IT Manager', 'department_id' => 2, 'is_active' => true],
            ['title' => 'Senior Developer', 'department_id' => 2, 'is_active' => true],
            ['title' => 'Junior Developer', 'department_id' => 2, 'is_active' => true],
            ['title' => 'Finance Manager', 'department_id' => 3, 'is_active' => true],
            ['title' => 'Accountant', 'department_id' => 3, 'is_active' => true],
            ['title' => 'Marketing Manager', 'department_id' => 4, 'is_active' => true],
            ['title' => 'Marketing Executive', 'department_id' => 4, 'is_active' => true],
            ['title' => 'Operations Manager', 'department_id' => 5, 'is_active' => true],
            ['title' => 'Operations Executive', 'department_id' => 5, 'is_active' => true],
        ];

        foreach ($designations as $designation) {
            Designation::create($designation);
        }

        // Create employee statuses
        $statuses = [
            ['name' => 'Active', 'color' => '#28a745', 'is_active' => true],
            ['name' => 'Probation', 'color' => '#17a2b8', 'is_active' => true],
            ['name' => 'Notice Period', 'color' => '#ffc107', 'is_active' => true],
            ['name' => 'Inactive', 'color' => '#6c757d', 'is_active' => true],
            ['name' => 'Terminated', 'color' => '#dc3545', 'is_active' => true],
        ];

        foreach ($statuses as $status) {
            EmployeeStatus::create($status);
        }

        // Create sample shifts
        $shifts = [
            [
                'name' => 'General Shift',
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'has_night_shift' => false,
                'break_start' => '13:00:00',
                'break_end' => '14:00:00',
                'is_flexible' => false,
                'working_hours' => 8.00,
                'is_active' => true
            ],
            [
                'name' => 'Night Shift',
                'start_time' => '22:00:00',
                'end_time' => '07:00:00',
                'has_night_shift' => true,
                'break_start' => '03:00:00',
                'break_end' => '04:00:00',
                'is_flexible' => false,
                'working_hours' => 9.00,
                'is_active' => true
            ],
            [
                'name' => 'Flexible Shift',
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'has_night_shift' => false,
                'is_flexible' => true,
                'working_hours' => 8.00,
                'is_active' => true
            ]
        ];

        foreach ($shifts as $shift) {
            Shift::create($shift);
        }

        // Create sample leave types
        $leaveTypes = [
            [
                'name' => 'Casual Leave',
                'short_name' => 'CL',
                'description' => 'Casual Leave for personal work',
                'type' => 'casual',
                'days_allowed' => 12,
                'requires_approval' => true,
                'is_active' => true
            ],
            [
                'name' => 'Sick Leave',
                'short_name' => 'SL',
                'description' => 'Leave for medical reasons',
                'type' => 'sick',
                'days_allowed' => 15,
                'requires_approval' => true,
                'is_active' => true
            ],
            [
                'name' => 'Annual Leave',
                'short_name' => 'AL',
                'description' => 'Annual vacation leave',
                'type' => 'paid',
                'days_allowed' => 18,
                'requires_approval' => true,
                'is_active' => true
            ],
            [
                'name' => 'Maternity Leave',
                'short_name' => 'ML',
                'description' => 'Leave for childbirth',
                'type' => 'maternity',
                'days_allowed' => 26,
                'requires_approval' => true,
                'is_active' => true
            ],
            [
                'name' => 'Paternity Leave',
                'short_name' => 'PL',
                'description' => 'Leave for new fathers',
                'type' => 'paternity',
                'days_allowed' => 15,
                'requires_approval' => true,
                'is_active' => true
            ],
        ];

        foreach ($leaveTypes as $leaveType) {
            LeaveType::create($leaveType);
        }

        // Create sample awards
        $awards = [
            [
                'name' => 'Employee of the Month',
                'description' => 'Awarded to the best performing employee of the month',
                'points_required' => 100.00,
                'award_icon' => 'trophy',
                'is_active' => true
            ],
            [
                'name' => 'Employee of the Year',
                'description' => 'Awarded to the best performing employee of the year',
                'points_required' => 500.00,
                'award_icon' => 'star',
                'is_active' => true
            ],
            [
                'name' => 'Team Player',
                'description' => 'Awarded for exceptional teamwork and collaboration',
                'points_required' => 75.00,
                'award_icon' => 'users',
                'is_active' => true
            ],
            [
                'name' => 'Innovation Award',
                'description' => 'Awarded for innovative ideas and solutions',
                'points_required' => 50.00,
                'award_icon' => 'lightbulb',
                'is_active' => true
            ]
        ];

        foreach ($awards as $award) {
            Award::create($award);
        }

        // Create loan types
        $loanTypes = [
            [
                'name' => 'Personal Loan',
                'description' => 'Loan for personal use',
                'interest_rate' => 12.5,
                'interest_type' => 'flat',
                'minimum_amount' => 10000.00,
                'maximum_amount' => 500000.00,
                'max_tenure_months' => 60,
                'is_active' => true,
                'requirements' => 'Valid employment proof, recent salary slips, PAN card'
            ],
            [
                'name' => 'Emergency Loan',
                'description' => 'Loan for emergency purposes',
                'interest_rate' => 10.0,
                'interest_type' => 'reducing',
                'minimum_amount' => 5000.00,
                'maximum_amount' => 100000.00,
                'max_tenure_months' => 24,
                'is_active' => true,
                'requirements' => 'Emergency proof, medical bills, etc.'
            ]
        ];

        foreach ($loanTypes as $loanType) {
            LoanType::create($loanType);
        }

        // Create employee statuses
        $employeeStatuses = [
            [
                'name' => 'Active',
                'description' => 'Currently employed and active',
                'color' => '#28a745',
                'is_active' => true
            ],
            [
                'name' => 'On Leave',
                'description' => 'Currently on leave',
                'color' => '#ffc107',
                'is_active' => true
            ],
            [
                'name' => 'Resigned',
                'description' => 'Employee has resigned',
                'color' => '#dc3545',
                'is_active' => true
            ],
            [
                'name' => 'Terminated',
                'description' => 'Employment terminated',
                'color' => '#dc3545',
                'is_active' => true
            ]
        ];

        foreach ($employeeStatuses as $status) {
            EmployeeStatus::create($status);
        }

        // Create sample employees
        $employees = [
            [
                'employee_id' => 'EMP001',
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john.doe@shreejihr.com',
                'phone' => '9876543210',
                'gender' => 'male',
                'date_of_birth' => '1990-05-15',
                'joining_date' => '2020-01-15',
                'department_id' => 2, // IT
                'designation_id' => 3, // IT Manager
                'status_id' => 1, // Active
                'shift_id' => 1, // General Shift
                'basic_salary' => 75000.00,
                'address' => '123 Tech Park, Bangalore',
                'city' => 'Bangalore',
                'state' => 'Karnataka',
                'country' => 'India',
                'pincode' => '560001',
                'password' => Hash::make('password'),
            ],
            [
                'employee_id' => 'EMP002',
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'email' => 'jane.smith@shreejihr.com',
                'phone' => '9876543211',
                'gender' => 'female',
                'date_of_birth' => '1992-08-22',
                'joining_date' => '2021-03-10',
                'department_id' => 1, // HR
                'designation_id' => 1, // HR Manager
                'status_id' => 1, // Active
                'shift_id' => 1, // General Shift
                'basic_salary' => 80000.00,
                'address' => '456 HR Street, Bangalore',
                'city' => 'Bangalore',
                'state' => 'Karnataka',
                'country' => 'India',
                'pincode' => '560002',
                'password' => Hash::make('password'),
            ],
            // Add more sample employees as needed
        ];

        foreach ($employees as $employeeData) {
            // Create user account first
            $user = User::create([
                'name' => $employeeData['first_name'] . ' ' . $employeeData['last_name'],
                'email' => $employeeData['email'],
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'status' => 'active',
            ]);
            
            // Assign employee role
            $user->assignRole('Employee');
            
            // Create employee with user ID
            $employee = Employee::create(array_merge($employeeData, [
                'user_id' => $user->id
            ]));
            $employee->save();
        }
    }
}
