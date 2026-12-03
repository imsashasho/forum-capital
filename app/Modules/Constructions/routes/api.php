<?php

use App\Modules\Constructions\Http\Controllers\ConstructionPublicController;
use Illuminate\Support\Facades\Route;

Route::get('/construction-gallery/{id}', [ConstructionPublicController::class, 'gallery'])->name('api.constructions.gallery');

Route::prefix('v1/constructions')
    ->group(function (): void {
        Route::get('/month', [ConstructionPublicController::class, 'month'])->name('api.constructions.month');
        Route::get('/map-markers', [ConstructionPublicController::class, 'mapMarkers'])->name('api.constructions.map-markers');
    });
