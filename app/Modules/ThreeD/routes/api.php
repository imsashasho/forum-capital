<?php

use App\Modules\ThreeD\Http\Controllers\ThreeDApiController;
use App\Modules\ThreeD\Http\Middleware\EnsureThreeDEnabled;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/three-d')
    ->middleware([EnsureThreeDEnabled::class])
    ->group(function (): void {
        Route::get('/structure', [ThreeDApiController::class, 'structure'])->name('api.three-d.structure');
        Route::get('/flats', [ThreeDApiController::class, 'flats'])->name('api.three-d.flats');

        Route::middleware(['auth', 'admin'])->group(function (): void {
            Route::post('/refresh', [ThreeDApiController::class, 'refresh'])->name('api.three-d.refresh');
        });
    });
