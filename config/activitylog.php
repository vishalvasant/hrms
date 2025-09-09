<?php

return [
    'default_log_name' => 'default',
    'default_auth_driver' => null,
    'subject_returns_soft_deleted_models' => false,
    'delete_records_older_than_days' => 365,
    'activity_model' => \App\Models\ActivityLog::class,
    'table_name' => 'activity_log',
    'database_connection' => env('DB_CONNECTION', 'mysql'),
];
