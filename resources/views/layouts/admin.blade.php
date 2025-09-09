<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shreeji HR - @yield('title')</title>
    
    <!-- Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap">

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="{{ asset('build/assets/app.js') }}"></script>

</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    @include('layouts.navigation')
    
    <div class="flex h-screen bg-gray-100">
        <!-- Sidebar -->
        <aside class="w-64 bg-white shadow-lg">
            <div class="p-4">
                <h1 class="text-2xl font-bold text-blue-600">Shreeji HR</h1>
            </div>
            
            <nav class="mt-4">
                <ul class="space-y-1">
                    <!-- Dashboard -->
                    <li>
                        <a href="{{ route('admin.dashboard') }}" 
                           class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/dashboard') ? 'bg-blue-50' : '' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                            </svg>
                            Dashboard
                        </a>
                    </li>

                    <!-- Employees -->
                    <li>
                        <a href="{{ route('admin.employees.index') }}" 
                           class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/employees*') ? 'bg-blue-50' : '' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                            Employees
                        </a>
                    </li>

                    <!-- Departments -->
                    <li>
                        <a href="{{ route('admin.departments.index') }}" 
                           class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/departments*') ? 'bg-blue-50' : '' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                            Departments
                        </a>
                    </li>

                    <!-- Designations -->
                    <li>
                        <a href="{{ route('admin.designations.index') }}" 
                           class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/designations*') ? 'bg-blue-50' : '' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            Designations
                        </a>
                    </li>

                    <!-- Attendance -->
                    <li x-data="{ open: {{ request()->is('admin/attendance*') ? 'true' : 'false' }} }">
                        <button @click="open = !open" class="w-full flex items-center justify-between px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/attendance*') ? 'bg-blue-50' : '' }}">
                            <div class="flex items-center">
                                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span>Attendance</span>
                            </div>
                            <svg :class="{'transform rotate-180': open}" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div x-show="open" class="mt-1 space-y-1 pl-12" x-transition>
                            <a href="{{ route('admin.attendance.index') }}" class="block px-2 py-1 text-sm text-gray-700 hover:bg-blue-50 rounded {{ request()->routeIs('admin.attendance.index') ? 'text-blue-600 font-medium' : '' }}">
                                Daily Log
                            </a>
                            <a href="{{ route('admin.attendance.summary') }}" class="block px-2 py-1 text-sm text-gray-700 hover:bg-blue-50 rounded {{ request()->routeIs('admin.attendance.summary') ? 'text-blue-600 font-medium' : '' }}">
                                Summary Report
                            </a>
                            <a href="{{ route('admin.attendance.bulk.upload') }}" class="block px-2 py-1 text-sm text-gray-700 hover:bg-blue-50 rounded {{ request()->routeIs('admin.attendance.bulk.upload') ? 'text-blue-600 font-medium' : '' }}">
                                Bulk Upload
                            </a>
                        </div>
                    </li>

                    <!-- Leave Management -->
                    <li>
                        <a href="{{ route('admin.leaves.index') }}" 
                           class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/leaves*') ? 'bg-blue-50' : '' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
                            </svg>
                            Leave Management
                        </a>
                    </li>

                    <!-- Payroll -->
                    <li>
                        <a href="{{ route('admin.payroll.index') }}" 
                           class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/payroll*') ? 'bg-blue-50' : '' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Payroll
                        </a>
                    </li>

                    <!-- Loans -->
                    <li>
                        <a href="{{ route('admin.loans.index') }}" 
                           class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/loans*') ? 'bg-blue-50' : '' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                            Loans
                        </a>
                    </li>

                    <!-- Awards -->
                    <li>
                        <a href="{{ route('admin.awards.index') }}" 
                           class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/awards*') ? 'bg-blue-50' : '' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            Awards
                        </a>
                    </li>

                    <!-- Expenses -->
                    <li>
                        <a href="{{ route('admin.expenses.index') }}" 
                           class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition duration-150 {{ request()->is('admin/expenses*') ? 'bg-blue-50' : '' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Expenses
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <header class="bg-white shadow">
                <div class="flex justify-between items-center px-6 py-4">
                    <h2 class="text-xl font-semibold text-gray-800">@yield('title')</h2>
                    <!-- User dropdown is now handled in the navigation component -->
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
                <div class="container mx-auto px-6 py-8">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    @stack('scripts')
</body>
</html>
