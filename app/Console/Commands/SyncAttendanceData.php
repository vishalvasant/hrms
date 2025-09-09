<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ShreejiApiService;
use Carbon\Carbon;

class SyncAttendanceData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:sync {--from= : Start date for sync (YYYY-MM-DD)} {--to= : End date for sync (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync attendance data from Shreeji API';

    /**
     * Execute the console command.
     */
    public function handle(ShreejiApiService $shreejiApi)
    {
        $startDate = $this->option('from') ?? Carbon::now()->startOfMonth()->format('Y-m-d');
        $endDate = $this->option('to') ?? Carbon::now()->format('Y-m-d');

        try {
            $this->info("Syncing attendance data from $startDate to $endDate");
            
            $shreejiApi->syncAttendanceData($startDate, $endDate);
            
            $this->info('Attendance data synced successfully!');
        } catch (\Exception $e) {
            $this->error('Error syncing attendance data: ' . $e->getMessage());
        }
    }
}
