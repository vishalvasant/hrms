<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Leave extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'days',
        'reason',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'is_half_day',
        'half_day_type',
        'comments',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'approved_at' => 'datetime',
        'is_half_day' => 'boolean',
        'days' => 'float',
    ];

    protected $appends = [
        'status_badge',
        'formatted_period',
    ];

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the employee that owns the leave.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the leave type that owns the leave.
     */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /**
     * Get the user who approved the leave.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the attendance records for the leave.
     */
    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Scope a query to only include pending leaves.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope a query to only include approved leaves.
     */
    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Get the status badge HTML.
     */
    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            self::STATUS_PENDING => ['warning', 'Pending'],
            self::STATUS_APPROVED => ['success', 'Approved'],
            self::STATUS_REJECTED => ['danger', 'Rejected'],
            self::STATUS_CANCELLED => ['secondary', 'Cancelled'],
        ];

        [$color, $label] = $statuses[$this->status] ?? ['secondary', 'Unknown'];
        return "<span class='badge bg-{$color}'>{$label}</span>";
    }

    /**
     * Get the formatted period attribute.
     */
    public function getFormattedPeriodAttribute(): string
    {
        $start = $this->start_date->format('M d, Y');
        $end = $this->end_date->format('M d, Y');
        
        if ($this->is_half_day) {
            $half = $this->half_day_type === 'first_half' ? ' (First Half)' : ' (Second Half)';
            return $start . $half;
        }
        
        return $start === $end ? $start : "{$start} to {$end}";
    }

    /**
     * Check if the leave is pending.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if the leave is approved.
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Check if the leave is rejected.
     */
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Check if the leave is for a specific date.
     */
    public function isForDate(Carbon $date): bool
    {
        return $date->between(
            $this->start_date->startOfDay(),
            $this->end_date->endOfDay()
        );
    }
}
