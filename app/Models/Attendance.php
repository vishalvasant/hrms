<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Attendance extends Model
{
    protected $table = 'attendance';

    protected $fillable = [
        'employee_id',
        'date',
        'check_in',
        'check_out',
        'total_hours',
        'status',
        'leave_id',
        'check_in_ip',
        'check_in_location',
        'check_out_ip',
        'check_out_location',
        'notes',
        'is_late',
        'is_early_departure',
        'is_overtime',
        'overtime_minutes',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'approved_at' => 'datetime',
        'is_late' => 'boolean',
        'is_early_departure' => 'boolean',
        'is_overtime' => 'boolean',
        'overtime_minutes' => 'integer',
        'total_hours' => 'decimal:2',
    ];

    protected $appends = [
        'status_badge',
        'formatted_check_in',
        'formatted_check_out',
        'formatted_working_hours',
        'formatted_overtime',
    ];

    // Status constants
    public const STATUS_PRESENT = 'present';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_HALF_DAY = 'half_day';
    public const STATUS_HOLIDAY = 'holiday';
    public const STATUS_LEAVE = 'on_leave';
    public const STATUS_WEEKLY_OFF = 'weekly_off';
    public const STATUS_LATE = 'late';
    public const STATUS_EARLY_DEPARTURE = 'early_departure';

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $model->calculateWorkingHours();
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leave(): BelongsTo
    {
        return $this->belongsTo(Leave::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeForEmployee(Builder $query, $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }

    public function scopeDateRange(Builder $query, $startDate, $endDate): Builder
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            self::STATUS_PRESENT => 'bg-green-100 text-green-800',
            self::STATUS_ABSENT => 'bg-red-100 text-red-800',
            self::STATUS_HALF_DAY => 'bg-yellow-100 text-yellow-800',
            self::STATUS_HOLIDAY => 'bg-blue-100 text-blue-800',
            self::STATUS_LEAVE => 'bg-purple-100 text-purple-800',
            self::STATUS_WEEKLY_OFF => 'bg-gray-100 text-gray-800',
            self::STATUS_LATE => 'bg-orange-100 text-orange-800',
            self::STATUS_EARLY_DEPARTURE => 'bg-pink-100 text-pink-800',
        ];

        $status = $this->status;
        $class = $statuses[$status] ?? 'bg-gray-100 text-gray-800';
        
        if ($this->is_late) {
            $class .= ' border-l-4 border-orange-500';
        }

        return sprintf(
            '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full %s">%s%s</span>',
            $class,
            ucfirst(str_replace('_', ' ', $status)),
            $this->is_late ? ' (Late)' : ''
        );
    }

    public function getFormattedCheckInAttribute(): ?string
    {
        return $this->check_in ? Carbon::parse($this->check_in)->format('h:i A') : '-';
    }

    public function getFormattedCheckOutAttribute(): ?string
    {
        return $this->check_out ? Carbon::parse($this->check_out)->format('h:i A') : '-';
    }

    public function getFormattedWorkingHoursAttribute(): ?string
    {
        if (!$this->check_in || !$this->check_out) {
            return '-';
        }

        $hours = floor($this->total_hours);
        $minutes = ($this->total_hours - $hours) * 60;
        
        return sprintf('%d h %02d m', $hours, $minutes);
    }

    public function getFormattedOvertimeAttribute(): ?string
    {
        if ($this->overtime_minutes <= 0) {
            return 'No overtime';
        }

        $hours = floor($this->overtime_minutes / 60);
        $minutes = $this->overtime_minutes % 60;
        
        return sprintf('%d h %02d m', $hours, $minutes);
    }

    public function isPresent(): bool
    {
        return in_array($this->status, [
            self::STATUS_PRESENT,
            self::STATUS_LATE,
            self::STATUS_EARLY_DEPARTURE,
        ]);
    }

    public function calculateWorkingHours(): void
    {
        if ($this->check_in && $this->check_out) {
            $checkIn = Carbon::parse($this->check_in);
            $checkOut = Carbon::parse($this->check_out);
            
            $totalMinutes = $checkOut->diffInMinutes($checkIn);
            $this->total_hours = round($totalMinutes / 60, 2);
            
            // Check for late arrival (after 9:30 AM)
            $this->is_late = $checkIn->format('H:i') > '09:30';
            
            // Check for early departure (before 6:00 PM)
            $this->is_early_departure = $checkOut->format('H:i') < '18:00';
            
            // Calculate overtime (after 8 hours of work)
            $regularHours = 8 * 60; // 8 hours in minutes
            $this->overtime_minutes = max(0, $totalMinutes - $regularHours);
            $this->is_overtime = $this->overtime_minutes > 0;
        }
    }

    public function checkLateStatus(): void
    {
        if (!$this->check_in || !$this->employee->shift) {
            return;
        }

        $shiftStart = Carbon::parse($this->employee->shift->start_time);
        $checkIn = Carbon::parse($this->check_in->format('H:i:s'));
        
        $this->is_late = $checkIn->gt($shiftStart);
        
        if ($this->is_late) {
            $this->status = self::STATUS_LATE;
        } elseif ($this->status === self::STATUS_LATE) {
            $this->status = self::STATUS_PRESENT;
        }
    }

    public function checkEarlyDepartureStatus(): void
    {
        if (!$this->check_out || !$this->employee->shift) {
            return;
        }

        $shiftEnd = Carbon::parse($this->employee->shift->end_time);
        $checkOut = Carbon::parse($this->check_out->format('H:i:s'));
        
        $this->is_early_departure = $checkOut->lt($shiftEnd);
        
        if ($this->is_early_departure && !$this->is_late) {
            $this->status = self::STATUS_EARLY_DEPARTURE;
        } elseif ($this->status === self::STATUS_EARLY_DEPARTURE) {
            $this->status = $this->is_late ? self::STATUS_LATE : self::STATUS_PRESENT;
        }
    }
}
