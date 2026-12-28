<?php

use App\Http\Controllers\InvoiceNewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'XSS'])->group(function () {
    Route::get('invoice-new/batch-create', [InvoiceNewController::class, 'batchCreate'])
        ->name('invoice-new.batch-create');
    Route::post('invoice-new/batch-store', [InvoiceNewController::class, 'batchStore'])
        ->name('invoice-new.batch-store');
});
