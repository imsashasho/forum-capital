<?php

use App\Modules\ConstructionProgress\Http\Controllers\ConstructionProgressPublicController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/construction-progress')
    ->group(function (): void {
        Route::get('/{id}', [ConstructionProgressPublicController::class, 'show'])
            ->whereNumber('id')
            ->name('api.construction-progress.show');
    });
