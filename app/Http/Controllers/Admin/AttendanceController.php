<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkAttendanceRequest;
use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AttendanceExport;
use App\Imports\AttendanceImport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Artisan;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = Attendance::with('employee')
            ->orderBy('date', 'desc');
            
        // Clone the query for statistics before applying pagination
        $statsQuery = clone $query;
        
        // Filter by employee
        if ($request->has('employee_id') && $request->employee_id) {
            $query->where('employee_id', $request->employee_id);
            $statsQuery->where('employee_id', $request->employee_id);
        }
        
        // Set default date range if not provided
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        // Apply date range filters
        $query->whereDate('date', '>=', $startDate)
              ->whereDate('date', '<=', $endDate);
        
        $statsQuery->whereDate('date', '>=', $startDate)
                  ->whereDate('date', '<=', $endDate);
        
        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
            $statsQuery->where('status', $request->status);
        }
        
        // Get statistics
        $stats = [
            'present' => (clone $statsQuery)->where('status', 'present')->count(),
            'absent' => (clone $statsQuery)->where('status', 'absent')->count(),
            'late' => (clone $statsQuery)->where('is_late', true)->count(),
        ];
        
        $attendances = $query->paginate(20)->withQueryString();
        
        // Get active employees for the filter dropdown
        $employees = Employee::where('is_active', true)
            ->orderBy('first_name')
            ->get()
            ->mapWithKeys(function ($employee) {
                return [$employee->id => $employee->first_name . ' ' . $employee->last_name . ' (' . $employee->employee_id . ')'];
            });
            
        // Define statuses for filter
        $statuses = [
            'present' => 'Present',
            'absent' => 'Absent',
            'half_day' => 'Half Day',
            'late' => 'Late',
            'on_leave' => 'On Leave'
        ];

        return view('admin.attendance.index', [
            'attendances' => $attendances,
            'employees' => $employees,
            'statuses' => $statuses,
            'stats' => $stats,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
    }

    public function markAttendance(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'status' => 'required|in:present,absent,half_day',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        Attendance::create($validated);

        return redirect()->route('admin.attendance.index')
            ->with('success', 'Attendance marked successfully');
    }

    public function edit(Attendance $attendance)
    {
        return view('admin.attendance.edit', compact('attendance'));
    }

    public function update(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'status' => 'required|in:present,absent,half_day,late,on_leave',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i|after:check_in',
            'notes' => 'nullable|string',
        ]);

        // Calculate working hours if both check-in and check-out are provided
        if (!empty($validated['check_in']) && !empty($validated['check_out'])) {
            $checkIn = Carbon::parse($validated['check_in']);
            $checkOut = Carbon::parse($validated['check_out']);
            $validated['total_hours'] = $checkOut->diffInHours($checkIn) + ($checkOut->diffInMinutes($checkIn) % 60) / 60;
        }

        $attendance->update($validated);

        return redirect()->route('admin.attendance.index')
            ->with('success', 'Attendance updated successfully');
    }
    
    /**
     * Show the bulk attendance upload form.
     */
    public function showBulkUploadForm()
    {
        return view('admin.attendance.bulk-upload');
    }
    
    /**
     * Process bulk attendance upload.
     */
    public function bulkStore(BulkAttendanceRequest $request)
    {
        try {
            $file = $request->file('attendance_file');
            $month = $request->input('month');
            
            // Import attendance data
            $import = new AttendanceImport($month);
            Excel::import($import, $file);
            
            return redirect()->route('admin.attendance.index')
                ->with('success', 'Bulk attendance uploaded successfully');
                
        } catch (\Exception $e) {
            return back()->with('error', 'Error uploading file: ' . $e->getMessage());
        }
    }
    
    /**
     * Download attendance template.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Employee ID',
            'Date (YYYY-MM-DD)',
            'Check In (HH:MM)',
            'Check Out (HH:MM)',
            'Status (present/absent/half_day/late/on_leave)',
            'Notes'
        ];
        
        $template = implode(',', $headers);
        
        return response()->streamDownload(function () use ($template) {
            echo $template;
        }, 'attendance_template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
    
    /**
     * Export attendance data.
     */
    public function export(Request $request)
    {
        $format = $request->get('format', 'xlsx');
        $filters = [
            'start_date' => $request->get('start_date'),
            'end_date' => $request->get('end_date'),
            'employee_id' => $request->get('employee_id'),
            'status' => $request->get('status'),
        ];
        
        $filename = 'attendance_report_' . now()->format('Y_m_d_His');
        
        if ($format === 'pdf') {
            $query = $this->getFilteredQuery($filters);
            $data = $query->get();
            $pdf = PDF::loadView('admin.attendance.export-pdf', compact('data', 'filters'));
            return $pdf->download($filename . '.pdf');
        }
        
        return Excel::download(new AttendanceExport($filters), $filename . '.' . $format);
    }
    
    /**
     * Get attendance summary by employee.
     */
    public function summary(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->endOfMonth()->format('Y-m-d'));
        $departmentId = $request->get('department_id');
        
        $query = Employee::with(['department', 'designation'])
            ->select('employees.*')
            ->selectSub(function($query) use ($startDate, $endDate) {
                $query->from('attendance')
                    ->whereColumn('attendance.employee_id', 'employees.id')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->where('status', 'present')
                    ->select(DB::raw('COUNT(*)'));
            }, 'present_days')
            ->selectSub(function($query) use ($startDate, $endDate) {
                $query->from('attendance')
                    ->whereColumn('attendance.employee_id', 'employees.id')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->where('status', 'absent')
                    ->select(DB::raw('COUNT(*)'));
            }, 'absent_days')
            ->selectSub(function($query) use ($startDate, $endDate) {
                $query->from('attendance')
                    ->whereColumn('attendance.employee_id', 'employees.id')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->where('status', 'half_day')
                    ->select(DB::raw('COUNT(*)'));
            }, 'half_days')
            ->selectSub(function($query) use ($startDate, $endDate) {
                $query->from('attendance')
                    ->whereColumn('attendance.employee_id', 'employees.id')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->where('status', 'late')
                    ->select(DB::raw('COUNT(*)'));
            }, 'late_days')
            ->where('is_active', true)
            ->orderBy('first_name');
            
        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }
        
        $employees = $query->get();
        
        // Get departments for filter
        $departments = \App\Models\Department::orderBy('name')->get();
        
        return view('admin.attendance.summary', compact('employees', 'departments', 'startDate', 'endDate', 'departmentId'));
    }
    
    /**
     * Get filtered attendance query based on filters.
     */
    private function getFilteredQuery(array $filters)
    {
        $query = Attendance::with('employee');
        
        if (!empty($filters['start_date'])) {
            $query->whereDate('date', '>=', $filters['start_date']);
        }
        
        if (!empty($filters['end_date'])) {
            $query->whereDate('date', '<=', $filters['end_date']);
        }
        
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }
        
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        
        return $query->orderBy('date', 'desc');
    }
    
    /**
     * Sync attendance records from the API for the last 24 hours
     */
    public function sync()
    {
        try {
            // Log the sync attempt
            \Log::info('Starting attendance sync process');
            
            // Run the attendance:fetch-daily command with output capture
            $exitCode = \Artisan::call('attendance:fetch-daily');
            $output = \Artisan::output();
            
            // Log the command output
            \Log::info('Attendance sync command output:', ['output' => $output]);
            
            if ($exitCode === 0) {
                // Check if there was any error in the output
                if (str_contains(strtolower($output), 'error') || str_contains(strtolower($output), 'failed')) {
                    \Log::warning('Attendance sync completed with warnings', ['output' => $output]);
                    return redirect()->route('admin.attendance.index')
                        ->with('warning', 'Attendance sync completed with some warnings. ' . 
                               'Some records may not have been processed. Please check the logs for details.');
                }
                
                \Log::info('Attendance sync completed successfully');
                return redirect()->route('admin.attendance.index')
                    ->with('success', 'Attendance records synchronized successfully!');
            } else {
                $errorMsg = 'Failed to sync attendance records. ';
                
                // Add more specific error messages based on the output
                if (str_contains(strtolower($output), 'authentication failed')) {
                    $errorMsg = 'Authentication with the attendance system failed. Please check the API credentials.';
                } elseif (str_contains(strtolower($output), 'connection')) {
                    $errorMsg = 'Could not connect to the attendance system. Please check your internet connection.';
                }
                
                \Log::error('Attendance sync failed', [
                    'exit_code' => $exitCode, 
                    'output' => $output
                ]);
                
                return redirect()->route('admin.attendance.index')
                    ->with('error', $errorMsg . ' Please check the logs for more details.');
            }
        } catch (\Exception $e) {
            \Log::error('Error in attendance sync', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->route('admin.attendance.index')
                ->with('error', 'An error occurred while syncing attendance: ' . $e->getMessage());
        }
    }
}
