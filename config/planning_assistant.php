<?php

return [
    'enabled' => env('LOCAL_PLANNING_AI', false),
    'model' => 'qwen3:8b',
    'driver' => env('PLANNING_AI_DRIVER', 'ollama'),
    'hosted' => [
        'url' => env('PLANNING_AI_API_URL'),
        'token' => env('PLANNING_AI_API_KEY'),
        'model' => env('PLANNING_AI_API_MODEL', 'Qwen/Qwen3-8B'),
    ],
];
