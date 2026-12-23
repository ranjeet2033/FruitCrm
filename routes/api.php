<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\SyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['throttle:api'])->group(function (): void {
    Route::get('/openapi.json', [SyncController::class, 'openApi'])->name('api.v1.openapi');
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('api.v1.login');

    Route::middleware(['auth:sanctum', 'api.tenant'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/devices', [AuthController::class, 'devices']);
        Route::delete('/devices/{id}', [AuthController::class, 'revokeDevice']);
        Route::post('/push/register', [AuthController::class, 'registerPush']);

        Route::get('/masters/{type}', [SyncController::class, 'masters']);
        Route::get('/dashboard/summary', [SyncController::class, 'dashboardSummary']);
        Route::get('/stock/lots', [SyncController::class, 'stockLots']);
        Route::get('/customers/{party}/ledger', [SyncController::class, 'customerLedger']);
        Route::get('/pattis/{patti}', [SyncController::class, 'pattiShow']);

        Route::middleware(['idempotent'])->group(function (): void {
            Route::post('/challans', [SyncController::class, 'createChallan']);
            Route::post('/sales', [SyncController::class, 'createSale']);
            Route::post('/receipts', [SyncController::class, 'createReceipt']);
        });
    });
});
