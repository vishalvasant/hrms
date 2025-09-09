<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class SettingsServiceProvider extends ServiceProvider
{
    /**
     * The settings table name.
     *
     * @var string
     */
    protected $table = 'settings';

    /**
     * The settings data.
     *
     * @var array
     */
    protected $settings = [];

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton('settings', function ($app) {
            return $this;
        });

        $this->mergeConfigFrom(config_path('settings.php'), 'settings');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Only use the settings database if the table exists
        if (!app()->runningInConsole() && Schema::hasTable($this->table)) {
            $this->loadSettings();
        }

        // Set the application name from settings
        if (!empty($this->get('company.name'))) {
            Config::set('app.name', $this->get('company.name'));
        }

        // Set the application timezone from settings
        if (!empty($this->get('company.timezone'))) {
            Config::set('app.timezone', $this->get('company.timezone'));
            date_default_timezone_set($this->get('company.timezone'));
        }

        // Set the locale from settings if available
        if (!empty($this->get('app.locale'))) {
            app()->setLocale($this->get('app.locale'));
        }
    }

    /**
     * Load settings from the database.
     */
    protected function loadSettings(): void
    {
        // Try to get settings from cache first
        if (config('settings.cache.enabled', true)) {
            $this->settings = Cache::remember('settings', 
                now()->addMinutes(config('settings.cache.ttl', 60)), 
                function () {
                    return $this->fetchSettingsFromDatabase();
                }
            );
        } else {
            $this->settings = $this->fetchSettingsFromDatabase();
        }

        // Merge with default settings from config
        $defaultSettings = config('settings', []);
        $this->settings = $this->mergeRecursiveDistinct($defaultSettings, $this->settings);
    }

    /**
     * Fetch settings from the database.
     *
     * @return array
     */
    protected function fetchSettingsFromDatabase(): array
    {
        try {
            $settings = [];
            $dbSettings = DB::table($this->table)->get();

            foreach ($dbSettings as $setting) {
                $value = $setting->value;
                
                // Try to decode JSON values
                if (is_string($value)) {
                    $decoded = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $value = $decoded;
                    } elseif (in_array(strtolower($value), ['true', 'false'])) {
                        $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                    } elseif (is_numeric($value)) {
                        $value = strpos($value, '.') !== false ? (float) $value : (int) $value;
                    }
                }

                Arr::set($settings, $setting->key, $value);
            }

            return $settings;
        } catch (\Exception $e) {
            // If there's an error (e.g., table doesn't exist), return empty array
            return [];
        }
    }

    /**
     * Get a setting value by key.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get($key, $default = null)
    {
        return \Illuminate\Support\Arr::get($this->settings, $key, $default);
    }

    /**
     * Set a setting value.
     *
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    public function set($key, $value): bool
    {
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value);
        }

        $setting = DB::table($this->table)->updateOrInsert(
            ['key' => $key],
            ['value' => $value, 'updated_at' => now()]
        );

        // Clear the cache
        $this->clearCache();

        // Reload settings
        $this->loadSettings();

        return $setting;
    }

    /**
     * Check if a setting exists.
     *
     * @param string $key
     * @return bool
     */
    public function has($key): bool
    {
        return array_has($this->settings, $key);
    }

    /**
     * Remove a setting.
     *
     * @param string $key
     * @return bool
     */
    public function forget($key): bool
    {
        $deleted = DB::table($this->table)->where('key', $key)->delete() > 0;
        
        if ($deleted) {
            $this->clearCache();
            $this->loadSettings();
        }
        
        return $deleted;
    }

    /**
     * Get all settings.
     *
     * @return array
     */
    public function all(): array
    {
        return $this->settings;
    }

    /**
     * Clear the settings cache.
     *
     * @return void
     */
    public function clearCache(): void
    {
        Cache::forget('settings');
    }

    /**
     * Merge two arrays recursively, distinct by key.
     *
     * @param array $array1
     * @param array $array2
     * @return array
     */
    protected function mergeRecursiveDistinct(array $array1, array $array2): array
    {
        $merged = $array1;

        foreach ($array2 as $key => $value) {
            if (is_array($value) && isset($merged[$key]) && is_array($merged[$key])) {
                $merged[$key] = $this->mergeRecursiveDistinct($merged[$key], $value);
            } else {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }
}
