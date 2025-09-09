<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeStatus;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index()
    {
        // Eager load all necessary relationships with fallback for missing relationships
        $employees = Employee::with([
            'department' => function($query) {
                $query->select('id', 'name');
            },
            'designation' => function($query) {
                $query->select('id', 'title');
            },
            'shift' => function($query) {
                $query->select('id', 'name');
            },
            'status' => function($query) {
                $query->select('id', 'name');
            }
        ])
        ->orderBy('created_at', 'desc')
        ->paginate(10);

        // Get filter options
        $departments = Department::pluck('name', 'id');
        $designations = Designation::pluck('title', 'id');
        $statuses = EmployeeStatus::pluck('name', 'id');
        $shifts = Shift::pluck('name', 'id');

        return view('admin.employees.index', compact(
            'employees', 
            'departments', 
            'designations', 
            'statuses', 
            'shifts'
        ));
    }

    public function create()
    {
        $departments = Department::pluck('name', 'id');
        $designations = Designation::pluck('title', 'id');
        $statuses = EmployeeStatus::pluck('name', 'id');
        $shifts = Shift::pluck('name', 'id');

        return view('admin.employees.create', compact('departments', 'designations', 'statuses', 'shifts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|unique:employees|string|max:20',
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'email' => 'required|email|unique:users|unique:employees',
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'required|date',
            'gender' => 'required|in:male,female,other',
            'joining_date' => 'required|date',
            'department_id' => 'required|exists:departments,id',
            'designation_id' => 'required|exists:designations,id',
            'status_id' => 'required|exists:employee_statuses,id',
            'shift_id' => 'required|exists:shifts,id',
            'basic_salary' => 'required|numeric|min:0',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:50',
            'state' => 'nullable|string|max:50',
            'country' => 'nullable|string|max:50',
            'pincode' => 'nullable|string|max:10',
            'pan_number' => 'nullable|string|max:10',
            'aadhar_number' => 'nullable|string|max:12',
            'pf_number' => 'nullable|string|max:20',
            'uan_number' => 'nullable|string|max:20',
            'esic_number' => 'nullable|string|max:20',
        ]);

        // Create user account
        $user = \App\Models\User::create([
            'name' => $validated['first_name'] . ' ' . $validated['last_name'],
            'email' => $validated['email'],
            'password' => \Hash::make('password'),
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        // Assign employee role
        $user->assignRole('Employee');

        // Create employee record
        $employee = Employee::create(array_merge($validated, [
            'user_id' => $user->id,
            'password' => \Hash::make('password'),
        ]));

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee created successfully');
    }

    public function edit(Employee $employee)
    {
        $departments = Department::pluck('name', 'id');
        $designations = Designation::pluck('title', 'id');
        $statuses = EmployeeStatus::pluck('name', 'id');
        $shifts = Shift::pluck('name', 'id');

        return view('admin.employees.edit', compact('employee', 'departments', 'designations', 'statuses', 'shifts'));
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'employee_id' => 'required|string|max:20|unique:employees,employee_id,' . $employee->id,
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'email' => 'required|email|unique:users|unique:employees,email,' . $employee->id,
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'required|date',
            'gender' => 'required|in:male,female,other',
            'joining_date' => 'required|date',
            'department_id' => 'required|exists:departments,id',
            'designation_id' => 'required|exists:designations,id',
            'status_id' => 'required|exists:employee_statuses,id',
            'shift_id' => 'required|exists:shifts,id',
            'basic_salary' => 'required|numeric|min:0',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:50',
            'state' => 'nullable|string|max:50',
            'country' => 'nullable|string|max:50',
            'pincode' => 'nullable|string|max:10',
            'pan_number' => 'nullable|string|max:10',
            'aadhar_number' => 'nullable|string|max:12',
            'pf_number' => 'nullable|string|max:20',
            'uan_number' => 'nullable|string|max:20',
            'esic_number' => 'nullable|string|max:20',
        ]);

        $employee->update($validated);

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee updated successfully');
    }

    public function destroy(Employee $employee)
    {
        // Soft delete the employee
        $employee->delete();

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee deleted successfully');
    }
}
