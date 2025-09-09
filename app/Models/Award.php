<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Award extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'icon',
        'points',
        'is_active',
    ];

    protected $casts = [
        'points' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'icon_html',
    ];

    /**
     * Get the employee awards for this award.
     */
    public function employeeAwards(): HasMany
    {
        return $this->hasMany(EmployeeAward::class);
    }

    /**
     * Scope a query to only include active awards.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the icon HTML.
     */
    public function getIconHtmlAttribute(): string
    {
        $icon = $this->icon ?: 'award';
        return "<i class='fas fa-{$icon} fa-2x text-warning'></i>";
    }

    /**
     * Check if the award is revocable.
     */
    public function isRevocable(): bool
    {
        return $this->points < 0;
    }

    /**
     * Get the points with sign.
     */
    public function getPointsWithSignAttribute(): string
    {
        return $this->points > 0 ? "+{$this->points}" : (string) $this->points;
    }
}
