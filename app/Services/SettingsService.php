<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;

class SettingsService
{
    /**
     * The cache key for settings.
     *
     * @var string
     */
    protected $cacheKey = 'app_settings';

    /**
     * The cache expiration time in minutes.
     *
     * @var int
     */
    protected $cacheExpiration = 1440; // 24 hours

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
     * Create a new settings service instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->loadSettings();
    }

    /**
     * Load settings from cache or database.
     *
     * @return void
     */
    protected function loadSettings()
    {
        // Try to get settings from cache first
        if (config('settings.cache.enabled', true)) {
            $this->settings = Cache::remember($this->cacheKey, 
                now()->addMinutes($this->cacheExpiration), 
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
    protected function fetchSettingsFromDatabase()
    {
        try {
            // Check if the settings table exists
            if (!Schema::hasTable($this->table)) {
                return [];
            }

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
        } catch (QueryException $e) {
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
        return Arr::get($this->settings, $key, $default);
    }

    /**
     * Set a setting value.
     *
     * @param string $key
     * @param mixed $value
     * @param string $type
     * @param string $group
     * @param string|null $description
     * @param bool $isPublic
     * @return bool
     */
    public function set($key, $value, $type = 'string', $group = 'general', $description = null, $isPublic = false)
    {
        // Update the in-memory settings
        Arr::set($this->settings, $key, $value);

        try {
            // Prepare the value for storage
            $storedValue = is_array($value) || is_object($value) ? json_encode($value) : $value;
            
            // Update or create the setting in the database
            $result = DB::table($this->table)->updateOrInsert(
                ['key' => $key],
                [
                    'value' => $storedValue,
                    'type' => $type,
                    'group' => $group,
                    'description' => $description,
                    'is_public' => $isPublic,
                    'updated_at' => now(),
                ]
            );

            // Clear the cache
            $this->clearCache();

            return $result;
        } catch (\Exception $e) {
            // Log the error or handle it as needed
            \Log::error("Failed to save setting '{$key}': " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if a setting exists.
     *
     * @param string $key
     * @return bool
     */
    public function has($key)
    {
        return Arr::has($this->settings, $key);
    }

    /**
     * Remove a setting.
     *
     * @param string $key
     * @return bool
     */
    public function forget($key)
    {
        try {
            // Remove from database
            $deleted = DB::table($this->table)
                ->where('key', $key)
                ->delete() > 0;
            
            if ($deleted) {
                // Remove from in-memory settings
                Arr::forget($this->settings, $key);
                
                // Clear the cache
                $this->clearCache();
                
                return true;
            }
            
            return false;
        } catch (\Exception $e) {
            // Log the error or handle it as needed
            \Log::error("Failed to delete setting '{$key}': " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all settings.
     *
     * @return array
     */
    public function all()
    {
        return $this->settings;
    }

    /**
     * Get all public settings.
     *
     * @return array
     */
    public function getPublicSettings()
    {
        try {
            $publicSettings = [];
            $dbSettings = DB::table($this->table)
                ->where('is_public', true)
                ->get();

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

                Arr::set($publicSettings, $setting->key, $value);
            }

            return $publicSettings;
        } catch (\Exception $e) {
            // If there's an error, return an empty array
            return [];
        }
    }

    /**
     * Get settings by group.
     *
     * @param string $group
     * @return array
     */
    public function getByGroup($group)
    {
        try {
            $groupSettings = [];
            $dbSettings = DB::table($this->table)
                ->where('group', $group)
                ->get();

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

                $groupSettings[$setting->key] = [
                    'value' => $value,
                    'type' => $setting->type,
                    'group' => $setting->group,
                    'description' => $setting->description,
                    'is_public' => (bool) $setting->is_public,
                    'created_at' => $setting->created_at,
                    'updated_at' => $setting->updated_at,
                ];
            }

            return $groupSettings;
        } catch (\Exception $e) {
            // If there's an error, return an empty array
            return [];
        }
    }

    /**
     * Clear the settings cache.
     *
     * @return void
     */
    public function clearCache()
    {
        Cache::forget($this->cacheKey);
    }

    /**
     * Merge two arrays recursively, distinct by key.
     *
     * @param array $array1
     * @param array $array2
     * @return array
     */
    protected function mergeRecursiveDistinct(array $array1, array $array2)
    {
        $merged = $array1;

        foreach ($array2 as $key => &$value) {
            if (is_array($value) && isset($merged[$key]) && is_array($merged[$key])) {
                $merged[$key] = $this->mergeRecursiveDistinct($merged[$key], $value);
            } else {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }

    /**
     * Get a setting value using dot notation.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function __get($key)
    {
        return $this->get($key);
    }

    /**
     * Set a setting value using dot notation.
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function __set($key, $value)
    {
        $this->set($key, $value);
    }

    /**
     * Check if a setting exists using dot notation.
     *
     * @param string $key
     * @return bool
     */
    public function __isset($key)
    {
        return $this->has($key);
    }

    /**
     * Remove a setting using dot notation.
     *
     * @param string $key
     * @return void
     */
    public function __unset($key)
    {
        $this->forget($key);
    }
}
