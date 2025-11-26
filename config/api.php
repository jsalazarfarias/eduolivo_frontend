<?php

return [
    'base_url' => env('API_BASE_URL', 'http://127.0.0.1:8001/api/v1'),
    'timeout' => env('API_TIMEOUT', 30),
    'endpoints' => [
        'auth' => [
            'login' => '/auth/login',
        ],
        'students' => '/students',
        'teachers' => '/teachers',
        'courses' => '/courses',
        'companies' => '/companies',
    ],
];