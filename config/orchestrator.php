<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Queue
    |--------------------------------------------------------------------------
    |
    | The default queue for workflow jobs. Individual jobs can override this.
    |
    */
    'default_queue' => env('WORKFLOW_DEFAULT_QUEUE', 'workflows'),

    /*
    |--------------------------------------------------------------------------
    | Lock Driver
    |--------------------------------------------------------------------------
    |
    | The driver used for distributed locking.
    | Supported: "cache", "database", "redis"
    |
    */
    'lock_driver' => env('WORKFLOW_LOCK_DRIVER', 'cache'),

    /*
    |--------------------------------------------------------------------------
    | Event Broadcasting
    |--------------------------------------------------------------------------
    |
    | Enable real-time event broadcasting for workflow status updates.
    |
    */
    'broadcasting' => [
        'enabled' => env('WORKFLOW_BROADCASTING', true),
        'connection' => env('WORKFLOW_BROADCAST_CONNECTION'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cleanup Settings
    |--------------------------------------------------------------------------
    |
    | Settings for automatic cleanup of old workflow data.
    |
    */
    'cleanup' => [
        'enabled' => env('WORKFLOW_CLEANUP_ENABLED', true),
        'retention_days' => env('WORKFLOW_RETENTION_DAYS', 30),
        'keep_failed' => env('WORKFLOW_KEEP_FAILED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Job Settings
    |--------------------------------------------------------------------------
    |
    | Default configuration for workflow jobs.
    |
    */
    'defaults' => [
        'timeout' => 300,
        'max_retries' => 3,
        'retry_strategy' => 'exponential',
        'retry_delay' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Monitoring
    |--------------------------------------------------------------------------
    |
    | Settings for workflow monitoring and alerting.
    |
    */
    'monitoring' => [
        'slow_job_threshold_ms' => env('WORKFLOW_SLOW_JOB_MS', 60000),
        'notify_on_failure' => env('WORKFLOW_NOTIFY_ON_FAILURE', true),
        'notification_channel' => env('WORKFLOW_NOTIFICATION_CHANNEL', 'slack'),
    ],
];
