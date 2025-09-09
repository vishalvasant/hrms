<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use App\Models\ActivityLog;
use Carbon\Carbon;

class ActivityLogTableSeeder extends Seeder
{
    public function run()
    {
        $users = User::take(3)->get();
        
        if ($users->isEmpty()) {
            $this->command->warn('No users found. Please run UserSeeder first.');
            return;
        }

        $activities = [
            ['Logged in', 'auth'],
            ['Updated profile', 'profile'],
            ['Created new employee', 'employee'],
            ['Updated attendance', 'attendance'],
            ['Generated payroll', 'payroll'],
            ['Approved leave request', 'leave'],
            ['Added new department', 'department'],
            ['Updated system settings', 'settings'],
        ];

        $now = Carbon::now();
        
        foreach (range(1, 50) as $i) {
            $user = $users->random();
            $activity = $activities[array_rand($activities)];
            $createdAt = $now->subDays(rand(0, 30))->subHours(rand(0, 24))->subMinutes(rand(0, 60));
            
            ActivityLog::create([
                'log_name' => $activity[1],
                'description' => $activity[0],
                'subject_type' => 'App\\Models\\User',
                'subject_id' => $user->id,
                'causer_type' => 'App\\Models\\User',
                'causer_id' => $user->id,
                'properties' => json_encode([
                    'ip' => '127.0.0.1',
                    'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
                    'url' => 'http://localhost:8000/' . $activity[1],
                ]),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
        
        $this->command->info('Dummy activity logs created successfully!');
    }
}
