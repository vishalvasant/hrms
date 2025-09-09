<?php

namespace App\Models;

use Spatie\Activitylog\Models\Activity as BaseActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends BaseActivity
{
    protected $table = 'activity_log';
    
    protected $dates = [
        'created_at',
        'updated_at',
    ];

    /**
     * Get the user that triggered the activity.
     */
    public function causer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the subject of the activity.
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the created_at attribute as a Carbon instance.
     */
    public function getCreatedAtAttribute($value)
    {
        return $value ? Carbon::parse($value) : null;
    }
    
    /**
     * Get the updated_at attribute as a Carbon instance.
     */
    public function getUpdatedAtAttribute($value)
    {
        return $value ? Carbon::parse($value) : null;
    }
}
