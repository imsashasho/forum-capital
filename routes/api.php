<?php

use App\Modules\Leads\Http\Controllers\LeadSubmissionController;
use App\Http\Controllers\Api\BrokerEventTriggerController;
use App\Http\Controllers\Api\FlatController;
use App\Http\Controllers\Api\FlatsController;
use App\Http\Controllers\Api\FlatsOldController;
use App\Http\Controllers\Api\FloorController;
use App\Http\Controllers\Api\GalleryController;
use App\Http\Controllers\Api\PdfController;
use App\Http\Controllers\Api\StructureController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::prefix('v1')->group(function () {
    Route::post('/send-lead', [LeadSubmissionController::class, 'store'])
        ->name('api.lead-submissions.store');
    Route::post('/send-leads', [LeadSubmissionController::class, 'store'])
        ->name('api.lead-submissions.store-bulk');

    Route::get('/structure', StructureController::class);
    Route::get('/flats', FlatsController::class);
    Route::get('/flats-old', FlatsOldController::class);
    Route::get('/oldflats', FlatsOldController::class);
    Route::get('/flat/{id}', FlatController::class);
    Route::get('/pdf/{id}', PdfController::class);
    Route::get('/floor', FloorController::class);
    Route::get('/get-spinhouse-gallery', GalleryController::class);

    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::post('/broker-event-trigger', BrokerEventTriggerController::class);
    });
});

require app_path('Modules/ThreeD/routes/api.php');
require app_path('Modules/Constructions/routes/api.php');
require app_path('Modules/ConstructionProgress/routes/api.php');
