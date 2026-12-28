<?php

use App\Http\Controllers\Marketing\ContractAddendumController;
use App\Http\Controllers\Marketing\DocumentRevisionController;
use App\Http\Controllers\Marketing\WageRateAgreementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'XSS', 'staff'])->group(function () {
    // Wage Rate Agreements (MK-03 AC2)
    Route::prefix('marketing/wage-rates')->name('marketing.wage-rates.')->group(function () {
        Route::get('/', [WageRateAgreementController::class, 'index'])->name('index');
        Route::get('/create', [WageRateAgreementController::class, 'create'])->name('create');
        Route::post('/', [WageRateAgreementController::class, 'store'])->name('store');
        Route::get('/{id}', [WageRateAgreementController::class, 'show'])->name('show');
        Route::post('/{id}/approve', [WageRateAgreementController::class, 'approve'])->name('approve');
        Route::get('/{id}/print', [WageRateAgreementController::class, 'print'])->name('print');
    });

    // Contract Addendums (MK-05 AC2-AC3)
    Route::prefix('marketing/addendums')->name('marketing.addendums.')->group(function () {
        Route::get('/', [ContractAddendumController::class, 'index'])->name('index');
        Route::get('/create', [ContractAddendumController::class, 'create'])->name('create');
        Route::post('/', [ContractAddendumController::class, 'store'])->name('store');
        Route::get('/{id}', [ContractAddendumController::class, 'show'])->name('show');
        Route::post('/{id}/approve', [ContractAddendumController::class, 'approve'])->name('approve');
        Route::post('/{id}/apply-to-billing', [ContractAddendumController::class, 'applyToBilling'])->name('apply-to-billing');
    });

    // Document Revise / Void / Draft Attachment Swap (MK-06 AC2)
    Route::prefix('marketing/revisions')->name('marketing.revisions.')->group(function () {
        Route::post('/{docType}/{id}/revise', [DocumentRevisionController::class, 'revise'])->name('revise');
        Route::post('/{docType}/{id}/void', [DocumentRevisionController::class, 'void'])->name('void');
        Route::post('/{docType}/{id}/swap-attachment', [DocumentRevisionController::class, 'swapDraftAttachment'])->name('swap-attachment');
    });
});
