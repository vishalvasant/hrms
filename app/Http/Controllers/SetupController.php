<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class SetupController extends Controller
{
    /**
     * Show the setup form.
     */
    public function showSetupForm()
    {
        // If admin already exists, redirect to login
        if (User::role('Admin')->exists()) {
            return redirect()->route('login');
        }

        return view('auth.setup');
    }

    /**
     * Handle the setup form submission.
     */
    public function setup(Request $request)
    {
        // If admin already exists, redirect to login
        if (User::role('Admin')->exists()) {
            return redirect()->route('login');
        }

        // Validate the request
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'company_name' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'timezone'],
        ]);

        // Create admin role if it doesn't exist
        $adminRole = Role::firstOrCreate(['name' => 'Admin'], [
            'display_name' => 'Administrator',
            'description' => 'System administrator with full access',
        ]);

        // Create admin user
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
            'timezone' => $validated['timezone'],
        ]);

        // Assign admin role to the user
        $user->assignRole($adminRole);

        // Create default roles and permissions if they don't exist
        $this->createDefaultRolesAndPermissions();

        // Log the user in
        auth()->login($user);

        // Update application settings
        settings([
            'company_name' => $validated['company_name'],
            'timezone' => $validated['timezone'],
            'date_format' => 'd-m-Y',
            'time_format' => 'H:i',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'is_setup_completed' => true,
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Setup completed successfully! Welcome to ' . config('app.name'));
    }

    /**
     * Create default roles and permissions.
     */
    protected function createDefaultRolesAndPermissions(): void
    {
        // Default roles
        $roles = [
            [
                'name' => 'HR',
                'display_name' => 'HR Manager',
                'description' => 'Human Resources manager with access to employee data',
            ],
            [
                'name' => 'Manager',
                'display_name' => 'Department Manager',
                'description' => 'Department manager with team management capabilities',
            ],
            [
                'name' => 'Accountant',
                'display_name' => 'Accountant',
                'description' => 'Finance department with access to payroll and expenses',
            ],
            [
                'name' => 'Employee',
                'display_name' => 'Employee',
                'description' => 'Regular employee with limited access',
            ],
        ];

        // Create roles
        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role['name']],
                $role
            );
        }

        // Default permissions
        $permissions = [
            // Dashboard
            ['name' => 'view_dashboard', 'display_name' => 'View Dashboard', 'group_name' => 'dashboard'],
            
            // Employee Management
            ['name' => 'view_employees', 'display_name' => 'View Employees', 'group_name' => 'employees'],
            ['name' => 'create_employees', 'display_name' => 'Create Employees', 'group_name' => 'employees'],
            ['name' => 'edit_employees', 'display_name' => 'Edit Employees', 'group_name' => 'employees'],
            ['name' => 'delete_employees', 'display_name' => 'Delete Employees', 'group_name' => 'employees'],
            ['name' => 'export_employees', 'display_name' => 'Export Employees', 'group_name' => 'employees'],
            
            // Department Management
            ['name' => 'view_departments', 'display_name' => 'View Departments', 'group_name' => 'departments'],
            ['name' => 'create_departments', 'display_name' => 'Create Departments', 'group_name' => 'departments'],
            ['name' => 'edit_departments', 'display_name' => 'Edit Departments', 'group_name' => 'departments'],
            ['name' => 'delete_departments', 'display_name' => 'Delete Departments', 'group_name' => 'departments'],
            
            // Designation Management
            ['name' => 'view_designations', 'display_name' => 'View Designations', 'group_name' => 'designations'],
            ['name' => 'create_designations', 'display_name' => 'Create Designations', 'group_name' => 'designations'],
            ['name' => 'edit_designations', 'display_name' => 'Edit Designations', 'group_name' => 'designations'],
            ['name' => 'delete_designations', 'display_name' => 'Delete Designations', 'group_name' => 'designations'],
            
            // Attendance Management
            ['name' => 'view_attendance', 'display_name' => 'View Attendance', 'group_name' => 'attendance'],
            ['name' => 'create_attendance', 'display_name' => 'Create Attendance', 'group_name' => 'attendance'],
            ['name' => 'edit_attendance', 'display_name' => 'Edit Attendance', 'group_name' => 'attendance'],
            ['name' => 'delete_attendance', 'display_name' => 'Delete Attendance', 'group_name' => 'attendance'],
            ['name' => 'import_attendance', 'display_name' => 'Import Attendance', 'group_name' => 'attendance'],
            
            // Leave Management
            ['name' => 'view_leaves', 'display_name' => 'View Leaves', 'group_name' => 'leaves'],
            ['name' => 'create_leaves', 'display_name' => 'Create Leave Requests', 'group_name' => 'leaves'],
            ['name' => 'edit_leaves', 'display_name' => 'Edit Leave Requests', 'group_name' => 'leaves'],
            ['name' => 'approve_leaves', 'display_name' => 'Approve/Reject Leaves', 'group_name' => 'leaves'],
            
            // Payroll Management
            ['name' => 'view_payroll', 'display_name' => 'View Payroll', 'group_name' => 'payroll'],
            ['name' => 'create_payroll', 'display_name' => 'Create Payroll', 'group_name' => 'payroll'],
            ['name' => 'process_payroll', 'display_name' => 'Process Payroll', 'group_name' => 'payroll'],
            ['name' => 'approve_payroll', 'display_name' => 'Approve Payroll', 'group_name' => 'payroll'],
            ['name' => 'pay_payroll', 'display_name' => 'Mark as Paid', 'group_name' => 'payroll'],
            
            // Loan Management
            ['name' => 'view_loans', 'display_name' => 'View Loans', 'group_name' => 'loans'],
            ['name' => 'create_loans', 'display_name' => 'Create Loan Requests', 'group_name' => 'loans'],
            ['name' => 'approve_loans', 'display_name' => 'Approve/Reject Loans', 'group_name' => 'loans'],
            ['name' => 'process_loan_payments', 'display_name' => 'Process Loan Payments', 'group_name' => 'loans'],
            
            // Awards & Recognition
            ['name' => 'view_awards', 'display_name' => 'View Awards', 'group_name' => 'awards'],
            ['name' => 'create_awards', 'display_name' => 'Create Awards', 'group_name' => 'awards'],
            ['name' => 'edit_awards', 'display_name' => 'Edit Awards', 'group_name' => 'awards'],
            ['name' => 'delete_awards', 'display_name' => 'Delete Awards', 'group_name' => 'awards'],
            
            // Settings
            ['name' => 'manage_settings', 'display_name' => 'Manage Settings', 'group_name' => 'settings'],
            ['name' => 'manage_roles', 'display_name' => 'Manage Roles & Permissions', 'group_name' => 'settings'],
            ['name' => 'manage_email_templates', 'display_name' => 'Manage Email Templates', 'group_name' => 'settings'],
            
            // Reports
            ['name' => 'view_reports', 'display_name' => 'View Reports', 'group_name' => 'reports'],
            ['name' => 'export_reports', 'display_name' => 'Export Reports', 'group_name' => 'reports'],
        ];

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }
    }
}
