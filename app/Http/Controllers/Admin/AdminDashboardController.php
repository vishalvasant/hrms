<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\ActivityLog;

class AdminDashboardController extends Controller
{
    public function index()
    {
        // Get statistics
        $statistics = [
            'total_employees' => DB::table('employees')->count(),
            'active_employees' => DB::table('employees')->where('is_active', true)->count(),
            'pending_leaves' => DB::table('leaves')->where('status', 'pending')->count(),
            'total_departments' => DB::table('departments')->count(),
            'total_designations' => DB::table('designations')->count(),
            'total_loans' => DB::table('loans')->count(),
            'total_awards' => DB::table('awards')->count(),
        ];

        // Get recent activities using the ActivityLog model
        $recentActivities = ActivityLog::with(['causer', 'subject'])
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($activity) {
                // Ensure we have proper Carbon instances
                if ($activity->created_at && is_string($activity->created_at)) {
                    $activity->created_at = \Carbon\Carbon::parse($activity->created_at);
                }
                if ($activity->updated_at && is_string($activity->updated_at)) {
                    $activity->updated_at = \Carbon\Carbon::parse($activity->updated_at);
                }
                return $activity;
            });

        return view('admin.dashboard', compact('statistics', 'recentActivities'));
    }
}
