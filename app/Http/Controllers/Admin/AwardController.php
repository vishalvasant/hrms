<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Award;
use App\Models\Employee;
use Illuminate\Http\Request;

class AwardController extends Controller
{
    public function index()
    {
        $awards = Award::with(['employeeAwards.employee'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('admin.awards.index', compact('awards'));
    }

    public function create()
    {
        $employees = Employee::select('id', 'first_name', 'last_name')
            ->get()
            ->pluck('full_name', 'id');
            
        return view('admin.awards.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'type' => 'required|string|max:50',
            'title' => 'required|string|max:100',
            'description' => 'required|string',
            'points' => 'required|integer|min:0',
            'date' => 'required|date',
            'certificate' => 'nullable|file|mimes:pdf|max:2048',
        ]);

        if ($request->hasFile('certificate')) {
            $validated['certificate'] = $request->file('certificate')->store('certificates');
        }

        Award::create($validated);

        return redirect()->route('admin.awards.index')
            ->with('success', 'Award created successfully');
    }

    public function edit(Award $award)
    {
        $employees = Employee::select('id', 'first_name', 'last_name')
            ->get()
            ->pluck('full_name', 'id');
            
        // Get the first employee award associated with this award
        $employeeAward = $award->employeeAwards()->first();
        $selectedEmployeeId = $employeeAward?->employee_id;
        $awardedDate = $employeeAward?->awarded_date?->format('Y-m-d');
            
        return view('admin.awards.edit', compact('award', 'employees', 'selectedEmployeeId', 'awardedDate'));
    }

    public function update(Request $request, Award $award)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'type' => 'required|string|max:50',
            'title' => 'required|string|max:100',
            'description' => 'required|string',
            'points' => 'required|integer|min:0',
            'date' => 'required|date',
            'certificate' => 'nullable|file|mimes:pdf|max:2048',
        ]);

        if ($request->hasFile('certificate')) {
            if ($award->certificate) {
                \Storage::delete($award->certificate);
            }
            $validated['certificate'] = $request->file('certificate')->store('certificates');
        }

        $award->update($validated);

        return redirect()->route('admin.awards.index')
            ->with('success', 'Award updated successfully');
    }

    public function destroy(Award $award)
    {
        if ($award->certificate) {
            \Storage::delete($award->certificate);
        }
        $award->delete();

        return redirect()->route('admin.awards.index')
            ->with('success', 'Award deleted successfully');
    }

    public function show(Award $award)
    {
        return view('admin.awards.show', compact('award'));
    }
}
