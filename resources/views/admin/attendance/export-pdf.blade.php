<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Attendance Report</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #333;
        }
        .header p {
            margin: 5px 0 0;
            color: #666;
        }
        .filters {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
        }
        .filters p {
            margin: 5px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #dee2e6;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
            text-align: center;
        }
        .status-present {
            color: #28a745;
            font-weight: bold;
        }
        .status-absent {
            color: #dc3545;
            font-weight: bold;
        }
        .status-half_day {
            color: #ffc107;
            font-weight: bold;
        }
        .status-late {
            color: #fd7e14;
            font-weight: bold;
        }
        .status-on_leave {
            color: #6f42c1;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Attendance Report</h1>
        <p>Generated on: {{ now()->format('F j, Y h:i A') }}</p>
    </div>

    <div class="filters">
        <p><strong>Report Period:</strong> 
            @if(!empty($filters['start_date']) && !empty($filters['end_date']))
                {{ \Carbon\Carbon::parse($filters['start_date'])->format('M j, Y') }} to 
                {{ \Carbon\Carbon::parse($filters['end_date'])->format('M j, Y') }}
            @else
                All dates
            @endif
        </p>
        @if(!empty($filters['employee_id']))
            @php
                $employee = \App\Models\Employee::find($filters['employee_id']);
            @endphp
            <p><strong>Employee:</strong> {{ $employee ? $employee->full_name : 'N/A' }}</p>
        @endif
        @if(!empty($filters['status']))
            <p><strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $filters['status'])) }}</p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Employee</th>
                <th>Employee ID</th>
                <th>Date</th>
                <th>Status</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Total Hours</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $index => $attendance)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $attendance->employee->full_name ?? 'N/A' }}</td>
                    <td>{{ $attendance->employee->employee_id ?? 'N/A' }}</td>
                    <td>{{ $attendance->date->format('M j, Y') }}</td>
                    <td class="status-{{ $attendance->status }}">
                        {{ ucfirst(str_replace('_', ' ', $attendance->status)) }}
                    </td>
                    <td>{{ $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('h:i A') : '-' }}</td>
                    <td>{{ $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('h:i A') : '-' }}</td>
                    <td>{{ $attendance->total_hours ? number_format($attendance->total_hours, 2) . ' hrs' : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">No attendance records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($data->count() > 0)
        <div class="summary">
            <h3>Summary Statistics</h3>
            <table>
                <tr>
                    <th>Total Records</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Half Day</th>
                    <th>Late</th>
                    <th>On Leave</th>
                </tr>
                <tr>
                    <td class="text-center">{{ $data->count() }}</td>
                    <td class="text-center">{{ $data->where('status', 'present')->count() }}</td>
                    <td class="text-center">{{ $data->where('status', 'absent')->count() }}</td>
                    <td class="text-center">{{ $data->where('status', 'half_day')->count() }}</td>
                    <td class="text-center">{{ $data->where('status', 'late')->count() }}</td>
                    <td class="text-center">{{ $data->where('status', 'on_leave')->count() }}</td>
                </tr>
            </table>
        </div>
    @endif

    <div class="footer">
        <p>Generated by {{ config('app.name') }} | Page <span class="pageNumber"></span> of <span class="totalPages"></span></p>
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $text = "Page {PAGE_NUM} of {PAGE_COUNT}";
            $size = 10;
            $font = $fontMetrics->getFont("DejaVu Sans");
            $width = $fontMetrics->get_text_width($text, $font, $size) / 2;
            $x = ($pdf->get_width() - $width) / 2;
            $y = $pdf->get_height() - 20;
            $pdf->page_text($x, $y, $text, $font, $size);
        }
    </script>
</body>
</html>
