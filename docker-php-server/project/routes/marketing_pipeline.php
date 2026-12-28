<?php

use App\Http\Controllers\Marketing\MarketingPipelineController;
use Illuminate\Support\Facades\Route;

// Marketing Wave 1: Lead Tracking / CRM Pipeline (MK-07)
Route::middleware(['auth', 'XSS', 'staff'])
    ->prefix('marketing/pipeline')
    ->name('marketing.pipeline.')
    ->group(function (): void {
        Route::get('/', [MarketingPipelineController::class, 'index'])->name('index');
        Route::get('{id}', [MarketingPipelineController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('{id}/stage', [MarketingPipelineController::class, 'updateStage'])->whereNumber('id')->name('update-stage');
        Route::post('{id}/follow-up', [MarketingPipelineController::class, 'storeFollowUp'])->whereNumber('id')->name('follow-up.store');
    });
