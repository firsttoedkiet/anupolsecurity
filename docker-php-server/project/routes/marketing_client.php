<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\SecurityEmploymentContractController;
use Illuminate\Support\Facades\Route;

Route::get('marketing/clients/{client}/summary-json', [ClientController::class, 'summaryJson'])
    ->middleware('staff')
    ->name('marketing.clients.summary-json');

Route::post('security-employment-contract/{id}/copy-master', [SecurityEmploymentContractController::class, 'copyMaster'])
    ->name('security-employment-contract.copy-master');

Route::post('security-employment-contract/{id}/renew', [SecurityEmploymentContractController::class, 'renew'])
    ->name('security-employment-contract.renew');

Route::post('security-employment-contract/{id}/attachments', [SecurityEmploymentContractController::class, 'uploadAttachments'])
    ->name('security-employment-contract.attachments');

Route::get('security-employment-contract/{id}/attachments/{type}', [SecurityEmploymentContractController::class, 'downloadAttachment'])
    ->whereIn('type', ['draft', 'signed'])
    ->middleware('signed')
    ->name('security-employment-contract.attachments.download');

Route::post('security-employment-contract/{id}/tracking', [SecurityEmploymentContractController::class, 'updateTracking'])
    ->name('security-employment-contract.tracking');
