<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Setup Routes - Only accessible if no admin user exists
Route::middleware(['web', 'guest'])->group(function () {
    Route::get('/setup', [SetupController::class, 'showSetupForm'])->name('setup.show');
    Route::post('/setup', [SetupController::class, 'setup'])->name('setup');
});

// Authentication Routes
require __DIR__.'/auth.php';

// Public Routes
Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

// Test route for checking asset loading
Route::get('/test-assets', function () {
    return view('test-assets');
})->name('test.assets');

// Debug route - remove after testing
Route::get('/debug/user', function () {
    if (auth()->check()) {
        $user = auth()->user();
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'is_super_admin' => $user->hasRole('Super Admin'),
        ];
    }
    return ['error' => 'Not authenticated'];
})->middleware('auth');

// Authenticated Routes - accessible by authenticated users with any role
Route::middleware(['auth', 'role:Super Admin|Admin|HR|Manager|Accountant|Employee'])->group(function () {
    // Dashboard
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin Routes - accessible by Super Admin and Admin roles
    Route::middleware(['auth', 'role:Super Admin|Admin|HR|Manager|Accountant|Employee'])->group(function () {
        // Dashboard
        Route::get('/dashboard', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'index'])
            ->name('admin.dashboard');
        
        // Employees Resource
        Route::resource('employees', \App\Http\Controllers\Admin\EmployeeController::class)
            ->names('admin.employees')
            ->except(['show']);
        
        // Departments Resource
        Route::resource('departments', \App\Http\Controllers\Admin\DepartmentController::class)
            ->names('admin.departments')
            ->except(['show']);
        
        // Designations Resource
        Route::resource('designations', \App\Http\Controllers\Admin\DesignationController::class)
            ->names('admin.designations')
            ->except(['show']);
        
        // Attendance Routes
        Route::resource('attendance', \App\Http\Controllers\Admin\AttendanceController::class)
            ->names('admin.attendance')
            ->except(['show']);
            
        // Mark Attendance
        Route::post('attendance/mark', [\App\Http\Controllers\Admin\AttendanceController::class, 'markAttendance'])
            ->name('admin.attendance.mark');
            
        // Bulk Attendance
        Route::get('attendance/bulk-upload', [\App\Http\Controllers\Admin\AttendanceController::class, 'showBulkUploadForm'])
            ->name('admin.attendance.bulk.upload');
            
        Route::post('attendance/bulk', [\App\Http\Controllers\Admin\AttendanceController::class, 'bulkStore'])
            ->name('admin.attendance.bulk');
            
        // Download Template
        Route::get('attendance/download-template', [\App\Http\Controllers\Admin\AttendanceController::class, 'downloadTemplate'])
            ->name('admin.attendance.download-template');
            
        // Export Attendance
        Route::get('attendance/export', [\App\Http\Controllers\Admin\AttendanceController::class, 'export'])
            ->name('admin.attendance.export');
            
        // Sync Attendance
        Route::post('attendance/sync', [\App\Http\Controllers\Admin\AttendanceController::class, 'sync'])
            ->name('admin.attendance.sync');
            
        // Attendance Summary
        Route::get('attendance/summary', [\App\Http\Controllers\Admin\AttendanceController::class, 'summary'])
            ->name('admin.attendance.summary');
        
        // Leave Management
        Route::resource('leaves', \App\Http\Controllers\Admin\LeaveController::class)
            ->names('admin.leaves')
            ->parameters(['leaves' => 'leave']);
            
        // Leave Approval Routes
        Route::prefix('leaves')->name('leaves.')->group(function () {
            Route::post('{leave}/approve', [\App\Http\Controllers\Admin\LeaveController::class, 'approve'])
                ->name('approve');
            Route::post('{leave}/reject', [\App\Http\Controllers\Admin\LeaveController::class, 'reject'])
                ->name('reject');
        });
        
        // Payroll Resource
        Route::resource('payroll', \App\Http\Controllers\Admin\PayrollController::class)
            ->names('admin.payroll')
            ->except(['edit', 'update', 'destroy']);
            
        // Generate Payroll
        Route::post('payroll/generate', [\App\Http\Controllers\Admin\PayrollController::class, 'generate'])
            ->name('admin.payroll.generate');
        
        // Loans Resource
        Route::resource('loans', \App\Http\Controllers\Admin\LoanController::class)
            ->names('admin.loans');
            
        // Loan Approval Routes
        Route::prefix('loans')->name('loans.')->group(function () {
            Route::post('{loan}/approve', [\App\Http\Controllers\Admin\LoanController::class, 'approve'])
                ->name('approve');
            Route::post('{loan}/reject', [\App\Http\Controllers\Admin\LoanController::class, 'reject'])
                ->name('reject');
        });
        
        // Awards Resource
        Route::resource('awards', \App\Http\Controllers\Admin\AwardController::class)
            ->names('admin.awards');
        
        // Expenses Resource
        Route::resource('expenses', \App\Http\Controllers\Admin\ExpenseController::class)
            ->names('admin.expenses')
            ->except(['show']);
            
        // Expense Approval Routes
        Route::prefix('expenses')->name('expenses.')->group(function () {
            Route::post('{expense}/approve', [\App\Http\Controllers\Admin\ExpenseController::class, 'approve'])
                ->name('approve');
            Route::post('{expense}/reject', [\App\Http\Controllers\Admin\ExpenseController::class, 'reject'])
                ->name('reject');
        });
        
        // Settings
        Route::get('settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])
            ->name('admin.settings.index');
        Route::post('settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])
            ->name('admin.settings.update');
    });

    // HR Routes
    Route::middleware(['auth', 'role:HR|Admin'])->group(function () {
        // HR and Admin routes here
    });

    // Manager Routes
    Route::middleware(['auth', 'role:Manager|Admin'])->group(function () {
        // Manager and Admin routes here
    });

    // Accountant Routes
    Route::middleware(['auth', 'role:Accountant|Admin'])->group(function () {
        // Accountant and Admin routes here
    });

    // Employee Routes
    Route::middleware(['role:Employee|Manager|HR|Accountant|Admin'])->group(function () {
        // All authenticated users except guests
    });
});
