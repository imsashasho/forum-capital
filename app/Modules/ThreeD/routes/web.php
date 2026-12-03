<?php

use App\Modules\ThreeD\Http\Controllers\ThreeDPageController;
use App\Modules\ThreeD\Http\Controllers\ThreeDAiAgentController;
use App\Modules\ThreeD\Http\Middleware\EnsureThreeDEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware([EnsureThreeDEnabled::class])->group(function (): void {
    Route::get('/3d', [ThreeDPageController::class, 'index'])->name('three-d.index');

    Route::prefix('api/v1/ai-agent')
        ->middleware(['throttle:api'])
        ->group(function (): void {
            Route::get('/history', [ThreeDAiAgentController::class, 'history'])->name('api.three-d.ai-agent.history');
            // Only /chat carries the extra limiter: it is the one endpoint that
            // costs a paid LLM call. history/reset/feedback are cheap and stay
            // on the shared `api` bucket.
            Route::post('/chat', [ThreeDAiAgentController::class, 'chat'])
                ->middleware('throttle:ai-chat')
                ->name('api.three-d.ai-agent.chat');
            Route::post('/reset', [ThreeDAiAgentController::class, 'reset'])->name('api.three-d.ai-agent.reset');
            Route::post('/feedback', [ThreeDAiAgentController::class, 'feedback'])->name('api.three-d.ai-agent.feedback');
        });
});
