<?php

return [
    'driver' => env('AUTH_DRIVER', 'database'),

    'providers' => [
        'database' => [
            'driver' => 'database',
        ],
        'csv' => [
            'driver' => 'csv',
            'file' => base_path('storage/users.csv')
        ],
    ],
];