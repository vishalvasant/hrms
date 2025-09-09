<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

class ConfigCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'config:cache-all';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cache all the application configuration files';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Caching all configuration files...');
        
        // Clear the existing configuration cache
        $this->callSilent('config:clear');
        
        // Cache the application configuration
        $this->callSilent('config:cache');
        
        // Cache the route configuration
        if (File::exists(base_path('routes')) && File::exists(base_path('routes/web.php'))) {
            $this->callSilent('route:cache');
            $this->info('Routes cached successfully!');
        } else {
            $this->warn('Routes not cached. Routes directory or web.php file not found.');
        }
        
        // Cache the view files
        if (File::exists(resource_path('views'))) {
            $this->callSilent('view:cache');
            $this->info('Views cached successfully!');
        } else {
            $this->warn('Views not cached. Views directory not found.');
        }
        
        // Cache the application events
        if (File::exists(app_path('Events')) && File::exists(app_path('Listeners'))) {
            $this->callSilent('event:cache');
            $this->info('Events and listeners cached successfully!');
        } else {
            $this->warn('Events and listeners not cached. Events/Listeners directories not found.');
        }
        
        // Cache the application packages
        $this->callSilent('package:discover');
        $this->info('Packages discovered and cached successfully!');
        
        // Clear and cache the application routes
        if (app()->routesAreCached()) {
            $this->callSilent('route:clear');
            $this->callSilent('route:cache');
            $this->info('Routes cleared and recached successfully!');
        }
        
        // Clear and cache the application configuration
        $this->callSilent('config:clear');
        $this->callSilent('config:cache');
        
        // Clear the application cache
        Cache::flush();
        
        $this->info('Configuration cached successfully!');
        
        return 0;
    }
}
