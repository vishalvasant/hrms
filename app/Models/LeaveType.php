<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'short_name',
        'description',
        'type',
        'days_allowed',
        'is_carry_forward',
        'max_carry_forward_days',
        'requires_approval',
        'is_active',
    ];

    protected $casts = [
        'days_allowed' => 'integer',
        'max_carry_forward_days' => 'integer',
        'is_carry_forward' => 'boolean',
        'requires_approval' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get the leaves for the leave type.
     */
    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    /**
     * Get the leave balances for the leave type.
     */
    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    /**
     * Scope a query to only include active leave types.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include paid leave types.
     */
    public function scopePaid($query)
    {
        return $query->where('type', 'paid');
    }

    /**
     * Get the type badge attribute.
     */
    public function getTypeBadgeAttribute(): string
    {
        $types = [
            'paid' => 'success',
            'unpaid' => 'secondary',
            'sick' => 'info',
            'casual' => 'primary',
            'maternity' => 'pink',
            'paternity' => 'blue',
            'bereavement' => 'dark',
            'other' => 'warning',
        ];

        $type = $this->type;
        $label = ucfirst($type);
        $color = $types[$type] ?? 'secondary';

        return "<span class='badge bg-{$color}'>{$label}</span>";
    }

    /**
     * Check if this leave type can be carried forward.
     */
    public function canCarryForward(): bool
    {
        return $this->is_carry_forward && $this->max_carry_forward_days > 0;
    }
}
