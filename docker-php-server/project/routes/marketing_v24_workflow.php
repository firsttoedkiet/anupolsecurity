<?php

use App\Http\Controllers\Marketing\MarketingV24PagesController;
use App\Http\Controllers\Marketing\MarketingWorkflowController;
use App\Http\Controllers\Marketing\MySignatureController;
use App\Http\Controllers\Marketing\ReferencePreviewController;
use App\Http\Controllers\SiteSurveyInfoController;
use Illuminate\Support\Facades\Route;

// Dedicated Demo v24 Workflow Pages (styled in existing Mantis/Anupol theme)
Route::middleware(['auth', 'XSS', 'staff'])->prefix('marketing')->name('marketing.v24.')->group(function () {
    Route::get('reference-preview/{type}/{id}', [ReferencePreviewController::class, 'show'])
        ->whereIn('type', ['survey', 'quotation', 'contract'])
        ->whereNumber('id')
        ->name('reference-preview');
    Route::get('workspace', [MarketingV24PagesController::class, 'workspace'])->name('workspace');

    Route::get('survey/create', [MarketingV24PagesController::class, 'surveyCreate'])->name('survey.create');
    Route::post('survey', [MarketingV24PagesController::class, 'surveyStore'])->name('survey.store');
    Route::get('survey/{id}', [MarketingV24PagesController::class, 'surveyShow'])->name('survey.show');
    Route::post('survey/{id}/submit-draft', [SiteSurveyInfoController::class, 'submitDraftToOp'])->name('survey.submit-draft');
    Route::get('api/client-picker', [SiteSurveyInfoController::class, 'clientPickerJson'])->name('api.client-picker');
    Route::get('patrol/survey/{id}', [MarketingV24PagesController::class, 'patrolSurveyForm'])->name('patrol.survey');

    Route::get('quotation/create', [MarketingV24PagesController::class, 'quotationCreate'])->name('quotation.create');
    Route::post('quotation', [MarketingV24PagesController::class, 'quotationStore'])->name('quotation.store');
    Route::get('quotation/{id}', [MarketingV24PagesController::class, 'quotationShow'])->name('quotation.show');

    Route::get('contract/{id}', [MarketingV24PagesController::class, 'contractShow'])->name('contract.show');
    Route::get('contract/{id}/work/billing', [MarketingV24PagesController::class, 'contractWorkBilling'])->name('contract.work.billing');
    Route::get('contract/{id}/work/manpower', [MarketingV24PagesController::class, 'contractWorkManpower'])->name('contract.work.manpower');
    Route::get('contract/{id}/work/equipment', [MarketingV24PagesController::class, 'contractWorkEquipment'])->name('contract.work.equipment');
});

// ลายเซ็นประจำตัวของผู้ใช้ที่เข้าสู่ระบบอยู่
Route::middleware(['auth', 'XSS'])->prefix('profile/signature')->name('profile.signature.')->group(function () {
    Route::get('/', [MySignatureController::class, 'edit'])->name('edit');
    Route::post('/', [MySignatureController::class, 'update'])->name('update');
    Route::delete('/', [MySignatureController::class, 'destroy'])->name('destroy');
});

// Dedicated Operations (OP) Survey Dispatch & Post-Signing Pages (separate from Marketing)
Route::middleware(['auth', 'XSS', 'staff'])->prefix('operations')->name('operations.v24.')->group(function () {
    Route::get('surveys', [MarketingV24PagesController::class, 'opSurveyIndex'])->name('surveys.index');
    Route::get('surveys/{id}', [MarketingV24PagesController::class, 'opSurveyShow'])->name('surveys.show');
    Route::get('contracts/{id}/work/manpower', [MarketingV24PagesController::class, 'contractWorkManpower'])->name('contract.work.manpower');
    Route::get('contracts/{id}/work/equipment', [MarketingV24PagesController::class, 'contractWorkEquipment'])->name('contract.work.equipment');
});

Route::middleware(['auth', 'XSS', 'staff'])->prefix('marketing/workflow')->name('marketing.workflow.')->group(function () {
    // Phase 1: Site Survey (MK <-> OP <-> Patrol)
    Route::get('patrol/inbox', [MarketingWorkflowController::class, 'patrolInbox'])
        ->name('patrol.inbox');
    Route::post('survey/{id}/assign-patrol', [MarketingWorkflowController::class, 'assignPatrol'])
        ->name('survey.assign-patrol');
    Route::post('survey/{id}/patrol-accept', [MarketingWorkflowController::class, 'patrolAccept'])
        ->name('survey.patrol-accept');
    Route::post('survey/{id}/patrol-draft', [MarketingWorkflowController::class, 'patrolSaveDraft'])
        ->name('survey.patrol-draft');
    Route::post('survey/{id}/patrol-submit', [MarketingWorkflowController::class, 'patrolSubmit'])
        ->name('survey.patrol-submit');
    Route::post('survey/{id}/op-review', [MarketingWorkflowController::class, 'opReviewSurvey'])
        ->name('survey.op-review');

    // Phase 2: Quotation (MK <-> Marketing Manager <-> Executive <-> Customer)
    Route::post('quotation/{id}/submit-mk-manager', [MarketingWorkflowController::class, 'submitQuotationToMkManager'])
        ->name('quotation.submit-mk-manager');
    Route::post('quotation/{id}/mk-manager-review', [MarketingWorkflowController::class, 'mkManagerReviewQuotation'])
        ->name('quotation.mk-manager-review');
    Route::post('quotation/{id}/submit-executive', [MarketingWorkflowController::class, 'submitQuotationToExecutive'])
        ->name('quotation.submit-executive');
    Route::post('quotation/{id}/executive-review', [MarketingWorkflowController::class, 'executiveReviewQuotation'])
        ->name('quotation.executive-review');
    Route::post('quotation/{id}/customer-response', [MarketingWorkflowController::class, 'quotationCustomerResponse'])
        ->name('quotation.customer-response');
    Route::patch('quotation/{id}/remarks', [MarketingWorkflowController::class, 'updateQuotationRemarks'])
        ->name('quotation.remarks');
    Route::get('quotation/{id}/revisions/{revision}/pdf', [MarketingWorkflowController::class, 'quotationRevisionPdf'])
        ->whereNumber('id')->whereNumber('revision')
        ->name('quotation.revision-pdf');
    Route::post('quotation/{id}/executive-discount', [MarketingWorkflowController::class, 'applyExecutiveDiscount'])
        ->name('quotation.executive-discount');
    Route::post('quotation/{id}/create-contract', [MarketingWorkflowController::class, 'createContractFromQuotation'])
        ->name('quotation.create-contract');

    // Phase 3: Contract (MK <-> Marketing Manager <-> Executive <-> Customer)
    Route::post('contract/{id}/submit-mk-manager', [MarketingWorkflowController::class, 'submitContractToMkManager'])
        ->name('contract.submit-mk-manager');
    Route::post('contract/{id}/mk-manager-review', [MarketingWorkflowController::class, 'mkManagerReviewContract'])
        ->name('contract.mk-manager-review');
    Route::post('contract/{id}/submit-executive', [MarketingWorkflowController::class, 'submitContractToExecutive'])
        ->name('contract.submit-executive');
    Route::post('contract/{id}/executive-review', [MarketingWorkflowController::class, 'executiveReviewContract'])
        ->name('contract.executive-review');
    Route::post('contract/{id}/send-to-client', [MarketingWorkflowController::class, 'sendContractToClient'])
        ->name('contract.send-to-client');
    Route::post('contract/{id}/customer-sign', [MarketingWorkflowController::class, 'contractCustomerSign'])
        ->name('contract.customer-sign');

    // Phase 4: Post-Signing 3-Way Handoff (Billing -> Finance, PR -> HR, Equipment -> Warehouse)
    Route::post('contract/{id}/handoff-all', [MarketingWorkflowController::class, 'handoffPostSigningAll'])
        ->name('contract.handoff-all');
    Route::post('contract/{id}/handoff-billing', [MarketingWorkflowController::class, 'handoffBillingToFinance'])
        ->name('contract.handoff-billing');
    Route::post('contract/{id}/handoff-hr', [MarketingWorkflowController::class, 'handoffPrToHr'])
        ->name('contract.handoff-hr');
    Route::post('contract/{id}/manpower-internal-ready', [MarketingWorkflowController::class, 'confirmInternalManpower'])
        ->name('contract.manpower-internal-ready');
    Route::post('contract/{id}/handoff-equipment-draft', [MarketingWorkflowController::class, 'handoffEquipmentDraftToOp'])
        ->name('contract.handoff-equipment-draft');
    Route::post('contract/{id}/handoff-equipment', [MarketingWorkflowController::class, 'handoffEquipmentToWarehouse'])
        ->name('contract.handoff-equipment');
});
