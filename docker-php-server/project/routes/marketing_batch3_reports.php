<?php

use App\Http\Controllers\Marketing\MarketingReportController;
use Illuminate\Support\Facades\Route;

// Marketing Batch 3: PDF & Excel Report Exports (MK-09 AC3)
Route::middleware(['auth', 'XSS', 'staff'])
    ->prefix('marketing/reports')
    ->name('marketing.reports.')
    ->group(function (): void {
        Route::get('contract-billing/export-pdf', [MarketingReportController::class, 'exportContractBillingPdf'])
            ->name('contract-billing.export-pdf');
        Route::get('contract-billing/export-excel', [MarketingReportController::class, 'exportContractBillingExcel'])
            ->name('contract-billing.export-excel');
        Route::get('annual-summary/export-excel', [MarketingReportController::class, 'exportAnnualSummaryExcel'])
            ->name('annual-summary.export-excel');
        Route::get('expiring-contracts/export-pdf', [MarketingReportController::class, 'exportExpiringPdf'])
            ->name('expiring-contracts.export-pdf');
        Route::get('expiring-contracts/export-excel', [MarketingReportController::class, 'exportExpiringExcel'])
            ->name('expiring-contracts.export-excel');
    });
