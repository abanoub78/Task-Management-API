<?php

/**
 * ─────────────────────────────────────────────────────────────────────────────
 * config/queue.php  →  relevant additions
 * ─────────────────────────────────────────────────────────────────────────────
 *
 * Set QUEUE_CONNECTION=redis in your .env for production.
 * Use QUEUE_CONNECTION=sync during local development to run jobs immediately.
 */

return [

    'default' => env('QUEUE_CONNECTION', 'database'),

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'redis' => [
            'driver'      => 'redis',
            'connection'  => 'default',
            'queue'       => env('REDIS_QUEUE', 'default'),
            'retry_after' => 90,
            'block_for'   => null,
            'after_commit' => false,
        ],

        'database' => [   // Fallback: requires jobs table
            'driver'      => 'database',
            'table'       => 'jobs',
            'queue'       => 'default',
            'retry_after' => 90,
            'after_commit' => false,
        ],
    ],

    'failed' => [
        'driver'   => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'mysql'),
        'table'    => 'failed_jobs',
    ],
];
