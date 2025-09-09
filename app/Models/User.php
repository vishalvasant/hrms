<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Permission\Traits\HasPermissions;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable,HasRoles,HasPermissions;

    // User Status
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_SUSPENDED = 'suspended';
    
    // User Types (kept for backward compatibility)
    public const TYPE_ADMIN = 'admin';
    public const TYPE_MANAGER = 'manager';
    public const TYPE_EMPLOYEE = 'employee';
    public const TYPE_HR = 'hr';
    public const TYPE_ACCOUNTANT = 'accountant';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'phone',
        'user_type',
        'status',
        'last_login_at',
        'last_login_ip',
        'timezone',
        'locale',
        'theme',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'email_verified_at',
        'profile_photo_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'last_login_at' => 'datetime',
        'two_factor_confirmed_at' => 'datetime',
        'settings' => 'array',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
        'is_active',
        'all_permissions',
        'can',
    ];

    /**
     * Get the employee associated with the user.
     */
    /**
     * Get all permissions for the user.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     * @return array
     */
    public function getAllPermissionsAttribute()
    {
        return $this->getAllPermissions()->pluck('name');
    }

    /**
     * Get all permissions for the user.
     *
     * @return array
     */
    public function getCanAttribute()
    {
        $permissions = [];
        foreach (Permission::all() as $permission) {
            $permissions[$permission->name] = $this->can($permission->name);
        }
        return $permissions;
    }

    /**
     * Get the employee associated with the user.
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    /**
     * Get the user's preferred locale.
     */
    public function preferredLocale(): string
    {
        return $this->locale ?? config('app.locale');
    }

    /**
     * Get the user's timezone.
     */
    public function getTimezoneAttribute($value)
    {
        return $value ?? config('app.timezone');
    }

    /**
     * Check if the user is active.
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('Admin') || $this->user_type === self::TYPE_ADMIN;
    }

    /**
     * Check if the user is an HR.
     */
    public function isHR(): bool
    {
        return $this->hasRole('HR') || $this->user_type === self::TYPE_HR || $this->isAdmin();
    }

    /**
     * Check if the user is a manager.
     */
    public function isManager(): bool
    {
        return $this->hasRole('Manager') || $this->user_type === self::TYPE_MANAGER || $this->isAdmin();
    }

    /**
     * Check if the user is an accountant.
     */
    public function isAccountant(): bool
    {
        return $this->hasRole('Accountant') || $this->user_type === self::TYPE_ACCOUNTANT || $this->isAdmin();
    }

    /**
     * Check if the user is a regular employee.
     */
    public function isEmployee(): bool
    {
        return $this->hasRole('Employee') || $this->user_type === self::TYPE_EMPLOYEE;
    }

    /**
     * Get the URL to the user's profile photo.
     */
    public function getProfilePhotoUrlAttribute(): string
    {
        if ($this->profile_photo_path) {
            return Storage::disk($this->profilePhotoDisk())->url($this->profile_photo_path);
        }

        if ($this->employee && $this->employee->profile_photo) {
            return $this->employee->profile_photo_url;
        }

        $name = trim(collect(explode(' ', $this->name))->map(function ($segment) {
            return mb_substr($segment, 0, 1);
        })->join(' '));

        return 'https://ui-avatars.com/api/?name='.urlencode($name).'&color=7F9CF5&background=EBF4FF';
    }

    /**
     * Get the disk that profile photos should be stored on.
     */
    protected function profilePhotoDisk(): string
    {
        return 'public';
    }

    /**
     * Record the user's last login timestamp and IP.
     */
    public function recordLogin(string $ip): bool
    {
        $this->last_login_at = now();
        $this->last_login_ip = $ip;
        return $this->save();
    }

    /**
     * Check if the user has the given permission.
     */
    public function hasPermission(string $permission): bool
    {
        // Super admin has all permissions
        if ($this->isAdmin()) {
            return true;
        }

        // Check if user has the permission directly or through a role
        return $this->hasPermissionTo($permission);
    }

    /**
     * Get the user's settings.
     */
    public function getSettingsAttribute($value)
    {
        $defaults = [
            'notifications' => [
                'email' => true,
                'sms' => false,
                'push' => true,
            ],
            'layout' => [
                'sidebar_collapsed' => false,
                'dark_mode' => false,
            ],
            'dashboard' => [
                'show_recent_activities' => true,
                'show_quick_stats' => true,
                'show_calendar' => true,
            ],
        ];

        return is_array($value) ? array_merge($defaults, $value) : $defaults;
    }

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include inactive users.
     */
    public function scopeInactive($query)
    {
        return $query->where('status', self::STATUS_INACTIVE);
    }

    /**
     * Scope a query to only include suspended users.
     */
    public function scopeSuspended($query)
    {
        return $query->where('status', self::STATUS_SUSPENDED);
    }

    /**
     * Get the user's full name.
     */
    public function getFullNameAttribute(): string
    {
        return $this->name;
    }

    /**
     * Get the user's initials.
     */
    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', $this->name))
            ->map(fn($word) => strtoupper(substr($word, 0, 1)))
            ->take(2)
            ->join('');
    }
}
