<?php

return [
    'api' => [
        'url' => env('QUIDKEY_API_URL', ''),
        'test' => env('QUIDKEY_TEST_MODE', false),
        'secret' => env('QUIDKEY_WEBHOOK_SECRET', ''),
    ],
];
