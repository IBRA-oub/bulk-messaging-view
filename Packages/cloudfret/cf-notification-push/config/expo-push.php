<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Expo Push Notification API
    |--------------------------------------------------------------------------
    |
    | Endpoint and request settings for the Expo Push Notification API.
    */

    'endpoint' => env('EXPO_PUSH_ENDPOINT', 'https://exp.host/--/api/v2/push/send'),
    'access_token' => env('EXPO_PUSH_ACCESS_TOKEN', ''),
    'timeout' => env('EXPO_PUSH_HTTP_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Chunking & queue
    |--------------------------------------------------------------------------
    |
    | The API accepts a maximum of 100 messages per request. The package will
    | split payloads into chunks using this setting.
    */

    'chunk_size' => env('EXPO_PUSH_CHUNK_SIZE', 100),

    'queue' => [
        'enabled' => env('EXPO_PUSH_QUEUE_ENABLED', true),
        'name' => env('EXPO_PUSH_QUEUE_NAME', 'default'),
    ],
];
