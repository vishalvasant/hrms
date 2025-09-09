<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAward extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'award_id',
        'awarded_date',
        'awarded_by',
        'points',
        'reason',
        'revoked_at',
        'revoked_by',
        'revoked_reason',
        'is_revoked',
    ];

    protected $casts = [
        'awarded_date' => 'date',
        'points' => 'integer',
        'revoked_at' => 'datetime',
        'is_revoked' => 'boolean',
    ];

    protected $appends = [
        'status',
        'formatted_awarded_date',
        'formatted_revoked_date',
    ];

    // Status constants
    public const STATUS_ACTIVE = 'active';
    public const STATUS_REVOKED = 'revoked';

    /**
     * Get the employee that owns the award.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the award that was given.
     */
    public function award(): BelongsTo
    {
        return $this->belongsTo(Award::class);
    }

    /**
     * Get the user who awarded this.
     */
    public function awardedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'awarded_by');
    }

    /**
     * Get the user who revoked this.
     */
    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /**
     * Scope a query to only include active awards.
     */
    public function scopeActive($query)
    {
        return $query->where('is_revoked', false);
    }

    /**
     * Scope a query to only include revoked awards.
     */
    public function scopeRevoked($query)
    {
        return $query->where('is_revoked', true);
    }

    /**
     * Get the status attribute.
     */
    public function getStatusAttribute(): string
    {
        return $this->is_revoked ? self::STATUS_REVOKED : self::STATUS_ACTIVE;
    }

    /**
     * Get the status badge HTML.
     */
    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            self::STATUS_ACTIVE => ['success', 'Active'],
            self::STATUS_REVOKED => ['danger', 'Revoked'],
        ];

        [$color, $label] = $statuses[$this->status] ?? ['secondary', 'Unknown'];
        return "<span class='badge bg-{$color}'>{$label}</span>";
    }

    /**
     * Get the formatted awarded date.
     */
    public function getFormattedAwardedDateAttribute(): string
    {
        return $this->awarded_date->format('M d, Y');
    }

    /**
     * Get the formatted revoked date.
     */
    public function getFormattedRevokedDateAttribute(): ?string
    {
        return $this->revoked_at ? $this->revoked_at->format('M d, Y') : null;
    }

    /**
     * Revoke this award.
     */
    public function revoke($userId, string $reason): bool
    {
        if ($this->is_revoked) {
            return false;
        }

        $this->update([
            'is_revoked' => true,
            'revoked_by' => $userId,
            'revoked_at' => now(),
            'revoked_reason' => $reason,
        ]);

        // Update employee's total points
        if ($this->employee) {
            $this->employee->decrement('total_points', $this->points);
        }

        return true;
    }

    /**
     * Restore a revoked award.
     */
    public function restoreAward($userId, string $reason): bool
    {
        if (!$this->is_revoked) {
            return false;
        }

        $this->update([
            'is_revoked' => false,
            'revoked_by' => null,
            'revoked_at' => null,
            'revoked_reason' => null,
        ]);

        // Update employee's total points
        if ($this->employee) {
            $this->employee->increment('total_points', $this->points);
        }

        return true;
    }

    /**
     * Check if the award can be revoked.
     */
    public function canBeRevoked(): bool
    {
        return !$this->is_revoked && $this->award && $this->award->isRevocable();
    }
}
