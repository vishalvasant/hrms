<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'year',
        'total_days',
        'used_days',
        'pending_days',
        'carried_forward_days',
        'remaining_days',
        'notes',
    ];

    protected $casts = [
        'year' => 'integer',
        'total_days' => 'float',
        'used_days' => 'float',
        'pending_days' => 'float',
        'carried_forward_days' => 'float',
        'remaining_days' => 'float',
    ];

    /**
     * Get the employee that owns the leave balance.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the leave type that owns the leave balance.
     */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /**
     * Scope a query to only include balances for a specific year.
     */
    public function scopeForYear($query, $year = null)
    {
        $year = $year ?: date('Y');
        return $query->where('year', $year);
    }

    /**
     * Get the available days (remaining - pending).
     */
    public function getAvailableDaysAttribute(): float
    {
        return max(0, $this->remaining_days - $this->pending_days);
    }

    /**
     * Check if there are enough available days for the requested leave.
     */
    public function hasEnoughDays(float $requestedDays): bool
    {
        return $this->available_days >= $requestedDays;
    }

    /**
     * Increment the used days.
     */
    public function incrementUsedDays(float $days): bool
    {
        $this->used_days += $days;
        $this->remaining_days = $this->total_days + $this->carried_forward_days - $this->used_days;
        return $this->save();
    }

    /**
     * Decrement the used days.
     */
    public function decrementUsedDays(float $days): bool
    {
        $this->used_days = max(0, $this->used_days - $days);
        $this->remaining_days = $this->total_days + $this->carried_forward_days - $this->used_days;
        return $this->save();
    }

    /**
     * Increment the pending days.
     */
    public function incrementPendingDays(float $days): bool
    {
        $this->pending_days += $days;
        return $this->save();
    }

    /**
     * Decrement the pending days.
     */
    public function decrementPendingDays(float $days): bool
    {
        $this->pending_days = max(0, $this->pending_days - $days);
        return $this->save();
    }

    /**
     * Carry forward remaining days to the next year.
     */
    public function carryForwardToNextYear(): ?LeaveBalance
    {
        if ($this->remaining_days <= 0) {
            return null;
        }

        $nextYear = $this->year + 1;
        $nextYearBalance = self::firstOrNew([
            'employee_id' => $this->employee_id,
            'leave_type_id' => $this->leave_type_id,
            'year' => $nextYear,
        ]);

        $carriedForwardDays = min(
            $this->remaining_days,
            $this->leaveType->max_carry_forward_days ?? 0
        );

        $nextYearBalance->carried_forward_days = $carriedForwardDays;
        $nextYearBalance->total_days = $nextYearBalance->total_days ?? $this->leaveType->days_allowed;
        $nextYearBalance->remaining_days = $nextYearBalance->total_days + $carriedForwardDays - $nextYearBalance->used_days;
        
        if ($nextYearBalance->save()) {
            $this->remaining_days -= $carriedForwardDays;
            $this->save();
            
            return $nextYearBalance;
        }

        return null;
    }
}
