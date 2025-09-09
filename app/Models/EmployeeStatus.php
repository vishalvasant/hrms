<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeStatus extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'color',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the employees for the status.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'status_id');
    }

    /**
     * Scope a query to only include active statuses.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the badge HTML for the status.
     */
    public function getBadgeAttribute(): string
    {
        return sprintf(
            '<span class="badge" style="background-color: %s; color: %s">%s</span>',
            $this->color,
            $this->getContrastColor($this->color),
            $this->name
        );
    }

    /**
     * Get contrast color for text based on background color.
     */
    private function getContrastColor($hexColor): string
    {
        // Remove # if present
        $hexColor = ltrim($hexColor, '#');
        
        // Convert hex to RGB
        $r = hexdec(substr($hexColor, 0, 2));
        $g = hexdec(substr($hexColor, 2, 2));
        $b = hexdec(substr($hexColor, 4, 2));
        
        // Calculate luminance
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        
        // Return black for light colors and white for dark colors
        return $luminance > 0.5 ? '#000000' : '#ffffff';
    }
}
