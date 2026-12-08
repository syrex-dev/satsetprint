<?php

return [
    'whatsapp' => [
        'daemon_url' => env('WHATSAPP_DAEMON_URL', 'http://127.0.0.1:3200'),
        'webhook_secret' => env('WHATSAPP_WEBHOOK_SECRET', ''),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
        'chat_id' => env('TELEGRAM_CHAT_ID', ''),
    ],

    'upload' => [
        'max_file_size_mb' => (int) env('SATSET_MAX_FILE_SIZE_MB', 25),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
    ],
];
