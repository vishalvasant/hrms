<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'settings';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'key';

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'description',
        'is_public',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'value' => 'json',
        'is_public' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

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
     * Get all settings from cache or database.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getAllSettings()
    {
        return Cache::remember($this->cacheKey, $this->cacheExpiration, function () {
            return $this->all()->pluck('value', 'key');
        });
    }

    /**
     * Get a setting value by key.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getSetting($key, $default = null)
    {
        $settings = $this->getAllSettings();
        return $settings->get($key, $default);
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
     * @return \App\Models\Setting
     */
    public function setSetting($key, $value, $type = 'string', $group = 'general', $description = null, $isPublic = false)
    {
        $setting = $this->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'group' => $group,
                'description' => $description,
                'is_public' => $isPublic,
            ]
        );

        $this->clearCache();

        return $setting;
    }

    /**
     * Remove a setting.
     *
     * @param string $key
     * @return bool
     */
    public function removeSetting($key)
    {
        $deleted = $this->where('key', $key)->delete() > 0;
        
        if ($deleted) {
            $this->clearCache();
        }
        
        return $deleted;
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
     * Get all public settings.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getPublicSettings()
    {
        return $this->where('is_public', true)
            ->get()
            ->pluck('value', 'key');
    }

    /**
     * Get settings by group.
     *
     * @param string $group
     * @return \Illuminate\Support\Collection
     */
    public function getSettingsByGroup($group)
    {
        return $this->where('group', $group)
            ->get()
            ->pluck('value', 'key');
    }

    /**
     * The "booting" method of the model.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if (is_array($model->value) || is_object($model->value)) {
                $model->value = json_encode($model->value);
            }
        });

        static::saved(function ($model) {
            $model->clearCache();
        });

        static::deleted(function ($model) {
            $model->clearCache();
        });
    }

    /**
     * Get the value of the setting.
     *
     * @param string $key
     * @return mixed
     */
    public function __get($key)
    {
        if (in_array($key, $this->fillable) || $key === $this->primaryKey) {
            return parent::__get($key);
        }

        return $this->getSetting($key);
    }
}
