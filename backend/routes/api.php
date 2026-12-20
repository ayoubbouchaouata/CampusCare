<?php

use App\Http\Controllers\Api\AdminSignalementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InterventionController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReferenceDataController;
use App\Http\Controllers\Api\SignalementController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/categories', [ReferenceDataController::class, 'categories']);
        Route::get('/services', [ReferenceDataController::class, 'services']);

        Route::get('/signalements', [SignalementController::class, 'index']);
        Route::post('/signalements', [SignalementController::class, 'store']);
        Route::patch('/signalements/{signalement}/close', [SignalementController::class, 'close']);
        Route::get('/signalements/{signalement}', [SignalementController::class, 'show']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);

        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/agents', [ReferenceDataController::class, 'agents']);
            Route::patch('/signalements/{signalement}/qualification', [AdminSignalementController::class, 'updateQualification']);
            Route::post('/signalements/{signalement}/assign', [AdminSignalementController::class, 'assign']);
            Route::post('/categories', [ReferenceDataController::class, 'storeCategory']);
            Route::post('/services', [ReferenceDataController::class, 'storeService']);
        });

        Route::middleware('role:technical_agent')->prefix('agent')->group(function () {
            Route::get('/assignments', [InterventionController::class, 'myAssignments']);
            Route::post('/signalements/{signalement}/interventions', [InterventionController::class, 'store']);
        });

        Route::middleware('role:admin,manager')->get('/dashboard/summary', [DashboardController::class, 'summary']);
    });
});
