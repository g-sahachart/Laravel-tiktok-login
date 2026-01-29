<?php

use App\Http\Controllers\TikTokAuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/tiktok/auth-url', [TikTokAuthController::class, 'authUrl']);
Route::match(['get', 'post'], '/tiktok/callback', [TikTokAuthController::class, 'callback']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [UserController::class, 'show']);
});
