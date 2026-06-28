<?php

/**
 * ─────────────────────────────────────────────────────────────────────────────
 * config/cache.php  →  relevant additions
 * ─────────────────────────────────────────────────────────────────────────────
 *
 * Set CACHE_DRIVER=redis in your .env
 * Ensure the 'redis' store supports tagging (it does by default in Laravel).
 *
 * Add inside the 'stores' array:
 */

// return [

//     'default' => env('CACHE_DRIVER', 'redis'),

//     'stores' => [

//         'redis' => [
//             'driver'     => 'redis',
//             'connection' => 'cache',
//             'lock_connection' => 'default',
//         ],

//         'array' => [   // Fallback for tests / local without Redis
//             'driver'    => 'array',
//             'serialize' => false,
//         ],

//         'file' => [
//             'driver' => 'file',
//             'path'   => storage_path('framework/cache/data'),
//         ],
//     ],

//     'prefix' => env('CACHE_PREFIX', 'task_mgmt_cache'),
// ];


return [

    'default' => env('CACHE_DRIVER', 'file'),

    'stores' => [

    'file' => [
        'driver' => 'file',
        'path' => storage_path('framework/cache/data'),
    ],

    'database' => [
        'driver' => 'database',
        'table' => 'cache',
        'connection' => null,
    ],

    'array' => [
        'driver' => 'array',
        'serialize' => false,
    ],

],

    'prefix' => env('CACHE_PREFIX', 'task_mgmt_cache'),
];
