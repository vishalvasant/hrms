<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Leave;
use App\Models\LeaveType;
use Illuminate\Http\Request;
use Carbon\Period;

class LeaveController extends Controller
{
    public function index()
    {
        $leaves = Leave::with(['employee', 'leaveType'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $leaveTypes = LeaveType::pluck('name', 'id');

        return view('admin.leaves.index', compact('leaves', 'leaveTypes'));
    }

    public function create()
    {
        $leaveTypes = LeaveType::pluck('name', 'id');
        return view('admin.leaves.create', compact('leaveTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type_id' => 'required|exists:leave_types,id',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'reason' => 'required|string',
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $leave = Leave::create($validated);

        // Calculate leave days
        $period = new Period($validated['from_date'], $validated['to_date']);
        $leave->days = $period->count();
        $leave->save();

        return redirect()->route('admin.leaves.index')
            ->with('success', 'Leave request created successfully');
    }

    public function edit(Leave $leave)
    {
        $leaveTypes = LeaveType::pluck('name', 'id');
        return view('admin.leaves.edit', compact('leave', 'leaveTypes'));
    }

    public function update(Request $request, Leave $leave)
    {
        $validated = $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'reason' => 'required|string',
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $leave->update($validated);

        // Recalculate leave days
        $period = new Period($validated['from_date'], $validated['to_date']);
        $leave->days = $period->count();
        $leave->save();

        return redirect()->route('admin.leaves.index')
            ->with('success', 'Leave request updated successfully');
    }

    public function approve(Leave $leave)
    {
        $leave->status = 'approved';
        $leave->approved_by = auth()->id();
        $leave->approved_at = now();
        $leave->save();

        return redirect()->route('admin.leaves.index')
            ->with('success', 'Leave request approved successfully');
    }

    public function reject(Leave $leave)
    {
        $leave->status = 'rejected';
        $leave->rejected_by = auth()->id();
        $leave->rejected_at = now();
        $leave->save();

        return redirect()->route('admin.leaves.index')
            ->with('success', 'Leave request rejected successfully');
    }
}
