<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MaintenanceModeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:maintenance 
                            {action : The action to perform (on, off, status, ip)}
                            {--ip=* : IP addresses to allow during maintenance mode}
                            {--message= : Custom message to display during maintenance mode}
                            {--retry= : Number of seconds after which the page should refresh}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage the application\'s maintenance mode';

    /**
     * The maintenance mode file path.
     *
     * @var string
     */
    protected $maintenanceFile;

    /**
     * The settings key for maintenance mode.
     *
     * @var string
     */
    protected $settingsKey = 'maintenance';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        $this->maintenanceFile = storage_path('framework/maintenance.php');
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $action = strtolower($this->argument('action'));
        
        switch ($action) {
            case 'on':
                return $this->enableMaintenanceMode();
            
            case 'off':
                return $this->disableMaintenanceMode();
            
            case 'status':
                return $this->displayMaintenanceStatus();
            
            case 'ip':
                return $this->manageAllowedIps();
            
            default:
                $this->error("Invalid action. Available actions: on, off, status, ip");
                return 1;
        }
    }

    /**
     * Enable maintenance mode.
     *
     * @return int
     */
    protected function enableMaintenanceMode()
    {
        if ($this->isMaintenanceMode()) {
            $this->info('Application is already in maintenance mode.');
            return 0;
        }

        // Get the maintenance message
        $message = $this->option('message') ?? 'The application is currently in maintenance mode. Please try again later.';
        
        // Get retry after seconds
        $retryAfter = $this->option('retry') ? (int) $this->option('retry') : 60;
        
        // Get allowed IPs
        $allowedIps = $this->option('ip');
        
        try {
            // Store maintenance mode settings in the database
            $this->updateMaintenanceSettings([
                'enabled' => true,
                'message' => $message,
                'retry_after' => $retryAfter,
                'allowed_ips' => $allowedIps,
                'started_at' => now()->toDateTimeString(),
            ]);
            
            // Create the maintenance file for backward compatibility
            if (!File::exists($this->maintenanceFile)) {
                File::put($this->maintenanceFile, '<?php $data = ' . var_export([
                    'time' => time(),
                    'message' => $message,
                    'retry' => $retryAfter,
                    'allowed' => $allowedIps,
                ], true) . ';');
            }
            
            $this->info('Application is now in maintenance mode.');
            
            if (!empty($allowedIps)) {
                $this->info('Allowed IPs: ' . implode(', ', $allowedIps));
            }
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Failed to enable maintenance mode: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Disable maintenance mode.
     *
     * @return int
     */
    protected function disableMaintenanceMode()
    {
        if (!$this->isMaintenanceMode()) {
            $this->info('Application is already out of maintenance mode.');
            return 0;
        }

        try {
            // Update maintenance mode settings in the database
            $this->updateMaintenanceSettings([
                'enabled' => false,
                'ended_at' => now()->toDateTimeString(),
            ]);
            
            // Remove the maintenance file if it exists
            if (File::exists($this->maintenanceFile)) {
                File::delete($this->maintenanceFile);
            }
            
            $this->info('Application is now live.');
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Failed to disable maintenance mode: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Display the current maintenance mode status.
     *
     * @return int
     */
    protected function displayMaintenanceStatus()
    {
        $isDown = $this->isMaintenanceMode();
        
        if ($isDown) {
            $this->info('Application is in maintenance mode.');
            
            $settings = $this->getMaintenanceSettings();
            
            $this->table(
                ['Setting', 'Value'],
                [
                    ['Status', '<fg=red>MAINTENANCE MODE</>'],
                    ['Message', $settings['message'] ?? 'N/A'],
                    ['Retry After', ($settings['retry_after'] ?? 60) . ' seconds'],
                    ['Started At', $settings['started_at'] ?? 'N/A'],
                    ['Allowed IPs', !empty($settings['allowed_ips']) ? implode(', ', $settings['allowed_ips']) : 'None'],
                ]
            );
            
            return 0;
        }
        
        $this->info('Application is live.');
        return 0;
    }

    /**
     * Manage allowed IPs for maintenance mode.
     *
     * @return int
     */
    protected function manageAllowedIps()
    {
        $action = $this->argument('action');
        $ips = $this->option('ip');
        
        if (empty($ips)) {
            $this->displayAllowedIps();
            return 0;
        }
        
        $settings = $this->getMaintenanceSettings();
        $allowedIps = $settings['allowed_ips'] ?? [];
        
        switch ($action) {
            case 'ip:add':
                $added = [];
                foreach ($ips as $ip) {
                    if (!in_array($ip, $allowedIps)) {
                        $allowedIps[] = $ip;
                        $added[] = $ip;
                    }
                }
                
                if (!empty($added)) {
                    $this->updateMaintenanceSettings(['allowed_ips' => $allowedIps]);
                    $this->info('Added IP(s): ' . implode(', ', $added));
                } else {
                    $this->info('No new IPs to add.');
                }
                break;
                
            case 'ip:remove':
                $removed = [];
                $allowedIps = array_filter($allowedIps, function($ip) use ($ips, &$removed) {
                    if (in_array($ip, $ips)) {
                        $removed[] = $ip;
                        return false;
                    }
                    return true;
                });
                
                if (!empty($removed)) {
                    $this->updateMaintenanceSettings(['allowed_ips' => array_values($allowedIps)]);
                    $this->info('Removed IP(s): ' . implode(', ', $removed));
                } else {
                    $this->info('No matching IPs to remove.');
                }
                break;
                
            default:
                $this->displayAllowedIps();
                break;
        }
        
        return 0;
    }

    /**
     * Display the list of allowed IPs.
     */
    protected function displayAllowedIps()
    {
        $settings = $this->getMaintenanceSettings();
        $allowedIps = $settings['allowed_ips'] ?? [];
        
        if (empty($allowedIps)) {
            $this->info('No IP addresses are currently allowed during maintenance mode.');
            return;
        }
        
        $this->info('The following IP addresses are allowed during maintenance mode:');
        $this->line(implode("\n", $allowedIps));
    }

    /**
     * Check if the application is in maintenance mode.
     *
     * @return bool
     */
    protected function isMaintenanceMode()
    {
        // First check the config
        if (config('app.maintenance.enabled', false)) {
            return true;
        }
        
        // Then check the database if the settings table exists
        try {
            if (app()->bound('settings')) {
                return (bool) app('settings')->get('maintenance.enabled', false);
            }
        } catch (\Exception $e) {
            // If there's an error (e.g., settings table doesn't exist), just continue
        }
        
        // Fall back to file-based check
        return File::exists($this->maintenanceFile);
    }

    /**
     * Get the current maintenance settings.
     *
     * @return array
     */
    protected function getMaintenanceSettings()
    {
        try {
            if (app()->bound('settings')) {
                return [
                    'enabled' => (bool) app('settings')->get('maintenance.enabled', false),
                    'message' => app('settings')->get('maintenance.message', 'The application is currently in maintenance mode. Please try again later.'),
                    'retry_after' => (int) app('settings')->get('maintenance.retry_after', 60),
                    'allowed_ips' => (array) app('settings')->get('maintenance.allowed_ips', []),
                    'started_at' => app('settings')->get('maintenance.started_at'),
                    'ended_at' => app('settings')->get('maintenance.ended_at'),
                ];
            }
        } catch (\Exception $e) {
            // If there's an error, fall back to file-based settings
        }
        
        // Fall back to file-based settings
        if (File::exists($this->maintenanceFile)) {
            $data = require $this->maintenanceFile;
            return [
                'enabled' => true,
                'message' => $data['message'] ?? 'The application is currently in maintenance mode. Please try again later.',
                'retry_after' => $data['retry'] ?? 60,
                'allowed_ips' => $data['allowed'] ?? [],
                'started_at' => isset($data['time']) ? date('Y-m-d H:i:s', $data['time']) : null,
                'ended_at' => null,
            ];
        }
        
        return [
            'enabled' => false,
            'message' => '',
            'retry_after' => 60,
            'allowed_ips' => [],
            'started_at' => null,
            'ended_at' => null,
        ];
    }

    /**
     * Update the maintenance settings in the database.
     *
     * @param array $updates
     * @return void
     */
    protected function updateMaintenanceSettings(array $updates)
    {
        if (!app()->bound('settings')) {
            return;
        }
        
        $settings = $this->getMaintenanceSettings();
        $settings = array_merge($settings, $updates);
        
        // Update each setting individually
        foreach ($settings as $key => $value) {
            app('settings')->set("maintenance.{$key}", $value);
        }
    }
}
