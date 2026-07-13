<?php

use App\Http\Controllers\Api\FeedController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\InteractionController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;

Route::post('/login', LoginController::class)->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/health', HealthController::class);
    Route::post('/posts', [PostController::class, 'store']);
    Route::post('/interactions', [InteractionController::class, 'store']);
    Route::get('/feed', FeedController::class);
    Route::get('/search', SearchController::class);
});
