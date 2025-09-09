@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <!-- Statistics Cards -->
    <div class="bg-white p-6 rounded-lg shadow">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Employees</h3>
            <a href="{{ route('admin.employees.index') }}" class="text-sm text-blue-600 hover:text-blue-800">View All</a>
        </div>
        <div class="flex space-x-4">
            <div class="flex-1">
                <p class="text-gray-600">Total Employees</p>
                <p class="text-2xl font-bold text-blue-600">{{ $statistics['total_employees'] }}</p>
            </div>
            <div class="flex-1">
                <p class="text-gray-600">Active Employees</p>
                <p class="text-2xl font-bold text-green-600">{{ $statistics['active_employees'] }}</p>
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Leave Requests</h3>
            <a href="{{ route('admin.leaves.index') }}" class="text-sm text-blue-600 hover:text-blue-800">View All</a>
        </div>
        <div class="flex-1">
            <p class="text-gray-600">Pending Leave Requests</p>
            <p class="text-2xl font-bold text-orange-600">{{ $statistics['pending_leaves'] }}</p>
        </div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Organization</h3>
            <a href="{{ route('admin.departments.index') }}" class="text-sm text-blue-600 hover:text-blue-800">View All</a>
        </div>
        <div class="space-y-2">
            <p class="text-gray-600">Departments</p>
            <p class="text-xl font-bold text-blue-600">{{ $statistics['total_departments'] }}</p>
            <p class="text-gray-600">Designations</p>
            <p class="text-xl font-bold text-blue-600">{{ $statistics['total_designations'] }}</p>
        </div>
    </div>
</div>

<div class="mt-6">
    <div class="bg-white p-6 rounded-lg shadow">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Recent Activities</h3>
            <a href="#" class="text-sm text-blue-600 hover:text-blue-800">View All</a>
        </div>
        <div class="space-y-4">
            @foreach($recentActivities as $activity)
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">{{ $activity->description }}</p>
                        <p class="text-xs text-gray-500">{{ $activity->created_at->diffForHumans() }}</p>
                    </div>
                    <div class="flex items-center">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            {{ $activity->causer_type }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
