<?php

return [
    'client_key' => env('TIKTOK_CLIENT_KEY'),
    'client_secret' => env('TIKTOK_CLIENT_SECRET'),
    'redirect_uri' => env('TIKTOK_REDIRECT_URI'),
    'scopes' => 'user.info.basic,user.info.profile,user.info.stats',

    'auth_url' => 'https://www.tiktok.com/v2/auth/authorize/',
    'token_url' => 'https://open.tiktokapis.com/v2/oauth/token/',
    'user_info_url' => 'https://open.tiktokapis.com/v2/user/info/',
];
