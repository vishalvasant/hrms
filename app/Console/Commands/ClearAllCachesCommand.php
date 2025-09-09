<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

class ClearAllCachesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:clear-all';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear all caches for the application';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Clearing all caches...');
        
        // Clear application cache
        $this->callCommand('cache:clear', 'Application cache cleared!');
        
        // Clear configuration cache
        $this->callCommand('config:clear', 'Configuration cache cleared!');
        
        // Clear route cache
        $this->callCommand('route:clear', 'Route cache cleared!');
        
        // Clear view cache
        $this->callCommand('view:clear', 'Compiled views cleared!');
        
        // Clear compiled files
        $this->callCommand('clear-compiled', 'Compiled services and packages removed!');
        
        // Clear permission cache
        if (class_exists('Spatie\Permission\PermissionServiceProvider')) {
            $this->callCommand('permission:cache-reset', 'Permission cache reset!');
        }
        
        // Clear settings cache if the settings service is available
        if (app()->bound('settings')) {
            try {
                app('settings')->clearCache();
                $this->info('Settings cache cleared!');
            } catch (\Exception $e) {
                $this->warn('Could not clear settings cache: ' . $e->getMessage());
            }
        }
        
        // Clear the application cache
        Artisan::call('cache:clear');
        
        // Clear the configuration cache
        Artisan::call('config:clear');
        
        // Clear the route cache
        Artisan::call('route:clear');
        
        // Clear the view cache
        Artisan::call('view:clear');
        
        // Clear the compiled services file
        Artisan::call('clear-compiled');
        
        // Rebuild the cache
        $this->callCommand('config:cache', 'Configuration cached successfully!');
        $this->callCommand('route:cache', 'Routes cached successfully!');
        $this->callCommand('view:cache', 'Compiled views cached successfully!');
        
        // Clear opcache if enabled
        if (function_exists('opcache_reset')) {
            opcache_reset();
            $this->info('OPcache reset!');
        }
        
        // Clear the application cache again
        Cache::flush();
        
        $this->info('');
        $this->info('All caches have been cleared and rebuilt!');
        
        return 0;
    }
    
    /**
     * Call an Artisan command and display the result.
     *
     * @param string $command
     * @param string $successMessage
     * @return void
     */
    protected function callCommand($command, $successMessage)
    {
        try {
            Artisan::call($command);
            $this->info($successMessage);
        } catch (\Exception $e) {
            $this->warn("Error executing {$command}: " . $e->getMessage());
        }
    }
}
