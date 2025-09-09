<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Employee extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'first_name',
        'middle_name',
        'last_name',
        'email',
        'password',
        'phone',
        'emergency_contact',
        'emergency_phone',
        'date_of_birth',
        'gender',
        'marital_status',
        'blood_group',
        'father_name',
        'mother_name',
        'spouse_name',
        'present_address',
        'permanent_address',
        'city',
        'state',
        'postal_code',
        'country',
        'department_id',
        'designation_id',
        'status_id',
        'shift_id',
        'employee_type',
        'joining_date',
        'confirmation_date',
        'termination_date',
        'exit_date',
        'exit_reason',
        'exit_notes',
        'basic_salary',
        'total_salary',
        'bank_name',
        'bank_account_number',
        'bank_ifsc_code',
        'pan_number',
        'aadhaar_number',
        'uan_number',
        'pf_number',
        'esi_number',
        'profile_photo',
        'resume',
        'offer_letter',
        'joining_letter',
        'contract',
        'id_proof',
        'address_proof',
        'other_documents',
        'notes',
        'last_login_at',
        'last_login_ip',
        'is_active',
        'total_points',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'joining_date' => 'date',
        'confirmation_date' => 'date',
        'termination_date' => 'date',
        'exit_date' => 'date',
        'last_login_at' => 'datetime',
        'basic_salary' => 'decimal:2',
        'total_salary' => 'decimal:2',
        'is_active' => 'boolean',
        'total_points' => 'integer',
        'other_documents' => 'array',
    ];

    protected $appends = [
        'full_name',
        'employment_status',
        'profile_photo_url',
        'years_of_service',
    ];

    // Employee Types
    public const TYPE_PERMANENT = 'permanent';
    public const TYPE_PROBATION = 'probation';
    public const TYPE_TRAINEE = 'trainee';
    public const TYPE_CONTRACT = 'contract';
    public const TYPE_INTERN = 'intern';

    // Gender Options
    public const GENDER_MALE = 'male';
    public const GENDER_FEMALE = 'female';
    public const GENDER_OTHER = 'other';

    // Marital Status Options
    public const MARITAL_SINGLE = 'single';
    public const MARITAL_MARRIED = 'married';
    public const MARITAL_DIVORCED = 'divorced';
    public const MARITAL_WIDOWED = 'widowed';

    /**
     * Get the department that the employee belongs to.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the designation of the employee.
     */
    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    /**
     * Get the status of the employee.
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(EmployeeStatus::class, 'status_id');
    }

    /**
     * Get the shift of the employee.
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * Get the leaves for the employee.
     */
    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    /**
     * Get the leave balances for the employee.
     */
    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    /**
     * Get the attendance records for the employee.
     */
    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get the awards for the employee.
     */
    public function awards(): HasMany
    {
        return $this->hasMany(EmployeeAward::class);
    }

    /**
     * Get the loans for the employee.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * Get the salary components for the employee.
     */
    public function salaryComponents(): HasMany
    {
        return $this->hasMany(EmployeeSalaryComponent::class);
    }

    /**
     * Get the payrolls for the employee.
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    /**
     * Get the user account associated with the employee.
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * Get the full name of the employee.
     */
    public function getFullNameAttribute(): string
    {
        $name = $this->first_name;
        
        if ($this->middle_name) {
            $name .= ' ' . $this->middle_name;
        }
        
        $name .= ' ' . $this->last_name;
        
        return trim($name);
    }

    /**
     * Get the employee's employment status.
     */
    public function getEmploymentStatusAttribute(): string
    {
        if ($this->termination_date && $this->termination_date->isPast()) {
            return 'Terminated';
        }
        
        if ($this->confirmation_date && $this->confirmation_date->isFuture()) {
            return 'Probation';
        }
        
        return 'Confirmed';
    }

    /**
     * Get the URL to the employee's profile photo.
     */
    public function getProfilePhotoUrlAttribute(): string
    {
        if ($this->profile_photo) {
            return asset('storage/' . $this->profile_photo);
        }
        
        // Default avatar based on gender
        $gender = strtolower($this->gender);
        $avatar = in_array($gender, ['female', 'f']) ? 'female' : 'male';
        
        return asset("images/avatars/{$avatar}-avatar.png");
    }

    /**
     * Get the years of service for the employee.
     */
    public function getYearsOfServiceAttribute(): ?int
    {
        if (!$this->joining_date) {
            return null;
        }
        
        return now()->diffInYears($this->joining_date);
    }

    /**
     * Check if the employee is on leave on the given date.
     */
    public function isOnLeave(\Carbon\Carbon $date): bool
    {
        return $this->leaves()
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->where('status', Leave::STATUS_APPROVED)
            ->exists();
    }

    /**
     * Get the leave balance for a specific leave type and year.
     */
    public function getLeaveBalance($leaveTypeId, $year = null): ?LeaveBalance
    {
        $year = $year ?: date('Y');
        
        return $this->leaveBalances()
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();
    }

    /**
     * Get the attendance for a specific date.
     */
    public function getAttendanceForDate(\Carbon\Carbon $date): ?Attendance
    {
        return $this->attendance()
            ->whereDate('date', $date->toDateString())
            ->first();
    }

    /**
     * Get the total points for the employee.
     */
    public function getTotalPointsAttribute(): int
    {
        return $this->awards()->active()->sum('points');
    }

    /**
     * Add points to the employee's total.
     */
    public function addPoints(int $points): bool
    {
        $this->increment('total_points', $points);
        return true;
    }

    /**
     * Deduct points from the employee's total.
     */
    public function deductPoints(int $points): bool
    {
        $this->decrement('total_points', $points);
        return true;
    }

    /**
     * Check if the employee is active.
     */
    public function isActive(): bool
    {
        return $this->is_active && 
               !$this->termination_date && 
               $this->joining_date && 
               $this->joining_date->isPast();
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'employee_id';
    }

    /**
     * Get the email address where password reset links are sent.
     */
    public function getEmailForPasswordReset()
    {
        return $this->email;
    }

    /**
     * Send the password reset notification.
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }
}
