<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\StatsController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'app' => config('app.name'),
    'time' => now()->toIso8601String(),
]));

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/stats/summary', [StatsController::class, 'summary']);

    Route::apiResource('customers', CustomerController::class);

    Route::apiResource('jobs', JobController::class);
    Route::post('/jobs/{job}/assign', [JobController::class, 'assign']);
    Route::patch('/jobs/{job}/status', [JobController::class, 'changeStatus']);
    Route::get('/jobs/{job}/history', [JobController::class, 'history']);
});
