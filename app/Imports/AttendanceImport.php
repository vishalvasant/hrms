<?php

namespace App\Imports;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class AttendanceImport implements ToCollection, WithHeadingRow, WithValidation
{
    protected $month;
    protected $processed = 0;
    protected $skipped = 0;
    protected $errors = [];

    public function __construct($month = null)
    {
        $this->month = $month ? Carbon::parse($month) : now();
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            try {
                // Skip if required fields are missing
                if (empty($row['employee_id']) || empty($row['date'])) {
                    $this->skipped++;
                    $this->errors[] = "Row " . ($index + 2) . ": Missing required fields (employee_id and date are required)";
                    continue;
                }

                // Find employee by ID or employee ID
                $employee = Employee::where('id', $row['employee_id'])
                    ->orWhere('employee_id', $row['employee_id'])
                    ->first();

                if (!$employee) {
                    $this->skipped++;
                    $this->errors[] = "Row " . ($index + 2) . ": Employee not found with ID " . $row['employee_id'];
                    continue;
                }

                // Parse and validate date
                try {
                    $date = Carbon::parse($row['date']);
                    
                    // If month is specified, ensure the date falls within that month
                    if ($this->month && $date->format('Y-m') !== $this->month->format('Y-m')) {
                        $this->skipped++;
                        $this->errors[] = "Row " . ($index + 2) . ": Date must be in " . $this->month->format('F Y');
                        continue;
                    }
                } catch (\Exception $e) {
                    $this->skipped++;
                    $this->errors[] = "Row " . ($index + 2) . ": Invalid date format. Use YYYY-MM-DD";
                    continue;
                }

                // Validate status
                $status = strtolower(trim($row['status'] ?? 'present'));
                if (!in_array($status, ['present', 'absent', 'half_day', 'late', 'on_leave'])) {
                    $status = 'present'; // Default to present if invalid status
                }

                // Parse times
                $checkIn = !empty($row['check_in']) ? $this->parseTime($row['check_in']) : null;
                $checkOut = !empty($row['check_out']) ? $this->parseTime($row['check_out']) : null;

                // Calculate total hours if both check-in and check-out are provided
                $totalHours = null;
                if ($checkIn && $checkOut) {
                    $checkInTime = Carbon::parse($checkIn);
                    $checkOutTime = Carbon::parse($checkOut);
                    $totalHours = $checkOutTime->diffInMinutes($checkInTime) / 60; // in hours
                }

                // Check if attendance already exists for this employee and date
                $attendance = Attendance::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'date' => $date->format('Y-m-d')
                    ],
                    [
                        'status' => $status,
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'total_hours' => $totalHours,
                        'notes' => $row['notes'] ?? null,
                        'is_late' => $status === 'late',
                        'is_early' => false, // You can calculate this if needed
                        'is_overtime' => false, // You can calculate this if needed
                    ]
                );

                $this->processed++;

            } catch (\Exception $e) {
                $this->skipped++;
                $this->errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
                continue;
            }
        }
    }

    public function rules(): array
    {
        return [
            '*.employee_id' => 'required',
            '*.date' => 'required|date_format:Y-m-d',
            '*.status' => 'nullable|in:present,absent,half_day,late,on_leave',
            '*.check_in' => 'nullable|date_format:H:i',
            '*.check_out' => 'nullable|date_format:H:i|after:*.check_in',
            '*.notes' => 'nullable|string|max:500',
        ];
    }

    public function customValidationMessages()
    {
        return [
            '*.employee_id.required' => 'Employee ID is required',
            '*.date.required' => 'Date is required',
            '*.date.date_format' => 'Date must be in YYYY-MM-DD format',
            '*.status.in' => 'Status must be one of: present, absent, half_day, late, on_leave',
            '*.check_in.date_format' => 'Check-in time must be in HH:MM format',
            '*.check_out.date_format' => 'Check-out time must be in HH:MM format',
            '*.check_out.after' => 'Check-out time must be after check-in time',
        ];
    }

    public function getProcessedCount()
    {
        return $this->processed;
    }

    public function getSkippedCount()
    {
        return $this->skipped;
    }

    public function getErrors()
    {
        return $this->errors;
    }

    /**
     * Parse time from various formats to H:i format
     */
    private function parseTime($time)
    {
        if (empty($time)) {
            return null;
        }

        // If it's already in H:i format
        if (preg_match('/^\d{1,2}:\d{2}$/', $time)) {
            return $time;
        }

        // If it's in H:i:s format
        if (preg_match('/^\d{1,2}:\d{2}:\d{2}$/', $time)) {
            return substr($time, 0, 5);
        }

        // If it's in 12-hour format with AM/PM
        try {
            return Carbon::parse($time)->format('H:i');
        } catch (\Exception $e) {
            return null;
        }
    }
}
