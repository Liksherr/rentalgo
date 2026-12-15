<?php

use App\Http\Controllers\Api\ApiTokenController;
use App\Http\Controllers\Api\VehicleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/tokens', [ApiTokenController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/vehicles', [VehicleController::class, 'index']);
    Route::get('/vehicles/estimate', [VehicleController::class, 'estimate']);
    Route::get('/vehicles/availability', [VehicleController::class, 'availability']);
    Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show']);

    Route::middleware(['auth:sanctum', 'role:admin'])->group(function (): void {
        Route::post('/vehicles', [VehicleController::class, 'store']);
        Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update']);
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy']);
        Route::delete('/tokens/current', [ApiTokenController::class, 'destroy']);
    });
});
