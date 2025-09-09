<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index()
    {
        $departments = Department::with(['manager' => function($query) {
            $query->select('id', 'first_name', 'last_name');
        }])
        ->orderBy('name')
        ->paginate(10);
        
        return view('admin.departments.index', compact('departments'));
    }

    public function create()
    {
        // Get all active employees for the manager dropdown
        $employees = \App\Models\Employee::where('is_active', true)
            ->orderBy('first_name')
            ->get()
            ->pluck('full_name', 'id');
            
        return view('admin.departments.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|unique:departments|string|max:100',
            'description' => 'nullable|string',
            'head_id' => 'nullable|exists:employees,id',
        ]);

        Department::create($validated);

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department created successfully');
    }

    public function edit(Department $department)
    {
        // Get all active employees for the manager dropdown
        $employees = \App\Models\Employee::where('is_active', true)
            ->orderBy('first_name')
            ->get()
            ->pluck('full_name', 'id');
            
        return view('admin.departments.edit', compact('department', 'employees'));
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:departments,name,' . $department->id,
            'description' => 'nullable|string',
            'head_id' => 'nullable|exists:employees,id',
        ]);

        $department->update($validated);

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department updated successfully.');
    }

    /**
     * Remove the specified department from storage.
     */
    public function destroy(Department $department)
    {
        // Prevent deletion if department has employees
        if ($department->employees()->count() > 0) {
            return redirect()->route('admin.departments.index')
                ->with('error', 'Cannot delete department with assigned employees. Please reassign or remove employees first.');
        }

        // Delete related designations if needed
        $department->designations()->delete();
        
        // Delete the department
        $department->delete();

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department deleted successfully.');
    }
}
