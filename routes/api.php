<?php

use App\Http\Controllers\Api\AdminStatsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\StatsController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware(['auth:sanctum', 'client.throttle'])->group(function () {
    Route::post('/events', [EventController::class, 'store'])->middleware('abilities:events:write');
    Route::get('/stats', [StatsController::class, 'show'])->middleware('abilities:stats:read');
    Route::get('/admin/stats', [AdminStatsController::class, 'show'])->middleware('abilities:stats:admin');
});
