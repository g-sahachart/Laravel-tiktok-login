<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'TikTok Login API',
    description: 'API for TikTok OAuth 2.0 login with Laravel Sanctum authentication',
)]
#[OA\Server(url: 'http://localhost:8000', description: 'Local development')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum Token',
    description: 'Enter the Sanctum token obtained from POST /api/tiktok/callback',
)]
abstract class Controller
{
    //
}
