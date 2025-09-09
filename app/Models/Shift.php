<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'has_night_shift',
        'break_start',
        'break_end',
        'is_flexible',
        'working_hours',
        'description',
        'is_active',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'break_start' => 'datetime',
        'break_end' => 'datetime',
        'has_night_shift' => 'boolean',
        'is_flexible' => 'boolean',
        'working_hours' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get the employees for the shift.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Scope a query to only include active shifts.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the shift timing attribute.
     */
    public function getTimingAttribute(): string
    {
        $start = \Carbon\Carbon::parse($this->start_time)->format('h:i A');
        $end = \Carbon\Carbon::parse($this->end_time)->format('h:i A');
        
        return "{$start} - {$end}";
    }

    /**
     * Get the break timing attribute.
     */
    public function getBreakTimingAttribute(): ?string
    {
        if (!$this->break_start || !$this->break_end) {
            return null;
        }
        
        $start = \Carbon\Carbon::parse($this->break_start)->format('h:i A');
        $end = \Carbon\Carbon::parse($this->break_end)->format('h:i A');
        
        return "{$start} - {$end}";
    }

    /**
     * Calculate if the given time is within shift hours.
     */
    public function isWithinShiftHours(\Carbon\Carbon $time): bool
    {
        $time = $time->format('H:i:s');
        $start = $this->start_time->format('H:i:s');
        $end = $this->end_time->format('H:i:s');

        if ($this->has_night_shift || $start < $end) {
            return $time >= $start && $time <= $end;
        }

        // For night shifts that cross midnight
        return $time >= $start || $time <= $end;
    }
}
