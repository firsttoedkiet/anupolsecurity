<?php

use App\Http\Controllers\Marketing\MarketingDashboardController;
use App\Http\Controllers\Marketing\MarketingReportController;
use Illuminate\Support\Facades\Route;

// Marketing Wave 3: Daily Dashboard & Contract/Billing Reports (MK-04, MK-09)
Route::middleware(['auth', 'XSS', 'staff'])
    ->prefix('marketing')
    ->name('marketing.')
    ->group(function (): void {
        Route::get('dashboard', [MarketingDashboardController::class, 'index'])->name('dashboard');

        Route::prefix('reports')->name('reports.')->group(function (): void {
            Route::get('contract-billing', [MarketingReportController::class, 'contractBilling'])->name('contract-billing');
            Route::get('annual-summary', [MarketingReportController::class, 'annualSummary'])->name('annual-summary');
            Route::get('expiring-contracts', [MarketingReportController::class, 'expiringContracts'])->name('expiring-contracts');
        });
    });
