<?php

use App\Http\Controllers\TikTokAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('login'));
Route::get('/auth/tiktok/redirect', [TikTokAuthController::class, 'redirect']);
Route::get('/dashboard', fn () => view('dashboard'));
