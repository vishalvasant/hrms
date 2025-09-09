<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\Employee;
use App\Models\SalaryComponent;
use Illuminate\Http\Request;
use Carbon\Period;

class PayrollController extends Controller
{
    public function index()
    {
        $payrolls = Payroll::with(['employee', 'salaryComponents'])
            ->orderBy('month', 'desc')
            ->paginate(10);

        return view('admin.payroll.index', compact('payrolls'));
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|date_format:Y-m',
            'year' => 'required|integer|min:2000|max:2099',
        ]);

        // Get all active employees
        $employees = Employee::where('is_active', true)->get();

        foreach ($employees as $employee) {
            // Check if payroll already exists for this month
            $existingPayroll = Payroll::where('employee_id', $employee->id)
                ->where('month', $validated['month'])
                ->where('year', $validated['year'])
                ->first();

            if (!$existingPayroll) {
                // Create new payroll
                $payroll = Payroll::create([
                    'employee_id' => $employee->id,
                    'month' => $validated['month'],
                    'year' => $validated['year'],
                    'basic_salary' => $employee->basic_salary,
                    'status' => 'draft',
                ]);

                // Add salary components
                $components = SalaryComponent::where('is_default', true)->get();
                foreach ($components as $component) {
                    $payroll->salaryComponents()->create([
                        'salary_component_id' => $component->id,
                        'amount' => $component->calculateAmount($employee),
                    ]);
                }
            }
        }

        return redirect()->route('admin.payroll.index')
            ->with('success', 'Payroll generated successfully for ' . $validated['month'] . '/' . $validated['year']);
    }

    public function approve(Payroll $payroll)
    {
        $payroll->status = 'approved';
        $payroll->approved_by = auth()->id();
        $payroll->approved_at = now();
        $payroll->save();

        return redirect()->route('admin.payroll.index')
            ->with('success', 'Payroll approved successfully');
    }

    public function reject(Payroll $payroll)
    {
        $payroll->status = 'rejected';
        $payroll->rejected_by = auth()->id();
        $payroll->rejected_at = now();
        $payroll->save();

        return redirect()->route('admin.payroll.index')
            ->with('success', 'Payroll rejected successfully');
    }

    public function show(Payroll $payroll)
    {
        return view('admin.payroll.show', compact('payroll'));
    }
}
