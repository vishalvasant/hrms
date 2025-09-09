@extends('layouts.admin')

@section('title', 'Attendance Summary')

@section('content')
<div class="bg-white p-6 rounded-lg shadow">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-lg font-semibold text-gray-800">Attendance Summary</h3>
        <div class="flex space-x-3">
            <a href="{{ route('admin.attendance.index') }}" 
               class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-gray-600 hover:bg-gray-700">
                Back to Attendance
            </a>
            <a href="{{ route('admin.attendance.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" 
               class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700">
                <svg class="-ml-1 mr-2 h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5 4v3H4a2 2 0 00-2 2v3a2 2 0 002 2h1v2a2 2 0 002 2h6a2 2 0 002-2v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a2 2 0 00-2-2H7a2 2 0 00-2 2zm8 0H7v3h6V4zm0 8H7v4h6v-4z" clip-rule="evenodd" />
                </svg>
                Export PDF
            </a>
            <a href="{{ route('admin.attendance.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" 
               class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700">
                <svg class="-ml-1 mr-2 h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
                Export Excel
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
        <form method="GET" action="{{ route('admin.attendance.summary') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
                <input type="date" name="start_date" id="start_date" 
                       value="{{ $startDate }}" 
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
            </div>
            
            <div>
                <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
                <input type="date" name="end_date" id="end_date" 
                       value="{{ $endDate }}" 
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
            </div>
            
            <div>
                <label for="department_id" class="block text-sm font-medium text-gray-700">Department</label>
                <select name="department_id" id="department_id" 
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                    <option value="">All Departments</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" {{ $departmentId == $department->id ? 'selected' : '' }}>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <div class="flex items-end">
                <button type="submit" 
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    Apply Filters
                </button>
            </div>
        </form>
    </div>

    <!-- Summary Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Present</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Absent</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Half Day</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Late</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Working Days</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Attendance %</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @php
                    $start = \Carbon\Carbon::parse($startDate);
                    $end = \Carbon\Carbon::parse($endDate);
                    $workingDays = $start->diffInDaysFiltered(function($date) {
                        return !$date->isWeekend();
                    }, $end) + 1; // +1 to include the end date
                @endphp
                
                @forelse($employees as $employee)
                    @php
                        $presentDays = $employee->present_days ?? 0;
                        $absentDays = $employee->absent_days ?? 0;
                        $halfDays = $employee->half_days ?? 0;
                        $lateDays = $employee->late_days ?? 0;
                        $totalPresent = $presentDays + ($halfDays * 0.5);
                        $attendancePercentage = $workingDays > 0 ? round(($totalPresent / $workingDays) * 100, 2) : 0;
                    @endphp
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10">
                                    <img class="h-10 w-10 rounded-full" 
                                         src="{{ $employee->profile_photo_url }}" 
                                         alt="{{ $employee->full_name }}">
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $employee->full_name }}
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        {{ $employee->employee_id }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                            {{ $employee->department->name ?? 'N/A' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center {{ $presentDays > 0 ? 'text-green-600 font-medium' : 'text-gray-500' }}">
                            {{ $presentDays }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center {{ $absentDays > 0 ? 'text-red-600 font-medium' : 'text-gray-500' }}">
                            {{ $absentDays }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center {{ $halfDays > 0 ? 'text-yellow-600 font-medium' : 'text-gray-500' }}">
                            {{ $halfDays }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center {{ $lateDays > 0 ? 'text-orange-600 font-medium' : 'text-gray-500' }}">
                            {{ $lateDays }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-500">
                            {{ $workingDays }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center font-medium">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                @if($attendancePercentage >= 90) bg-green-100 text-green-800
                                @elseif($attendancePercentage >= 75) bg-blue-100 text-blue-800
                                @elseif($attendancePercentage >= 50) bg-yellow-100 text-yellow-800
                                @else bg-red-100 text-red-800 @endif">
                                {{ $attendancePercentage }}%
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">
                            No attendance records found for the selected filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Summary Stats -->
    @if($employees->count() > 0)
        <div class="mt-8">
            <h4 class="text-md font-medium text-gray-900 mb-4">Summary Statistics</h4>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <p class="text-sm font-medium text-blue-800">Total Employees</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $employees->count() }}</p>
                </div>
                <div class="bg-green-50 p-4 rounded-lg">
                    <p class="text-sm font-medium text-green-800">Average Attendance</p>
                    <p class="text-2xl font-bold text-green-600">
                        {{ number_format($employees->avg(function($emp) use ($workingDays) {
                            $present = $emp->present_days ?? 0;
                            $halfDays = $emp->half_days ?? 0;
                            $totalPresent = $present + ($halfDays * 0.5);
                            return $workingDays > 0 ? ($totalPresent / $workingDays) * 100 : 0;
                        }), 2) }}%
                    </p>
                </div>
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <p class="text-sm font-medium text-yellow-800">Average Lateness</p>
                    <p class="text-2xl font-bold text-yellow-600">
                        {{ number_format($employees->avg('late_days') ?? 0, 1) }} days
                    </p>
                </div>
                <div class="bg-red-50 p-4 rounded-lg">
                    <p class="text-sm font-medium text-red-800">Average Absenteeism</p>
                    <p class="text-2xl font-bold text-red-600">
                        {{ number_format($employees->avg('absent_days') ?? 0, 1) }} days
                    </p>
                </div>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
    // Set default dates if not set
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T')[0];
        const firstDay = new Date();
        firstDay.setDate(1);
        const firstDayStr = firstDay.toISOString().split('T')[0];
        
        if (!document.getElementById('start_date').value) {
            document.getElementById('start_date').value = firstDayStr;
        }
        
        if (!document.getElementById('end_date').value) {
            document.getElementById('end_date').value = today;
        }
    });
</script>
@endpush
@endsection
