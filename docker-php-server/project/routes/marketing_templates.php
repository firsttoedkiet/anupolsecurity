<?php

use App\Http\Controllers\Marketing\DocumentTemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'XSS', 'staff'])
    ->prefix('marketing/templates')
    ->name('marketing.templates.')
    ->group(function () {
        Route::get('/', [DocumentTemplateController::class, 'index'])->name('index');
        Route::get('/create', [DocumentTemplateController::class, 'create'])->name('create');
        Route::post('/', [DocumentTemplateController::class, 'store'])->name('store');
        Route::post('/sync-contract-settings', [DocumentTemplateController::class, 'syncContractSettings'])->name('sync-contract-settings');
        Route::get('/company-profiles/latest-json', [DocumentTemplateController::class, 'latestCompanyProfilesJson'])->name('company-profiles.latest-json');
        Route::get('/versions/{version}/download', [DocumentTemplateController::class, 'downloadVersion'])->middleware('signed')->name('versions.download');
        Route::get('/{id}', [DocumentTemplateController::class, 'show'])->name('show');
        Route::post('/{id}/versions', [DocumentTemplateController::class, 'storeVersion'])->name('versions.store');
    });
