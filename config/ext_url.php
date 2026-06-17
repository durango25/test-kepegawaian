<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),
    'whatsapp_api_url' => env('WHATSAPP_API_URL', 'http://127.0.0.1:3001'),
    'whatsapp_api_internal_secret' => env('WHATSAPP_API_INTERNAL_SECRET'),

    'apple_redirect_binding' => env('APPLE_REDIRECT_BINDING', 'http://127.0.0.1:8001/auth/google/callback-binding'),
    'google_redirect_binding' => env('GOOGLE_REDIRECT_BINDING', 'http://127.0.0.1:8001/auth/apple/callback-binding'),
];
