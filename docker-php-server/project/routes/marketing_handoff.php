<?php

use App\Http\Controllers\ClientUserAssignmentController;
use App\Http\Controllers\Marketing\NewSiteHandoffController;
use App\Http\Controllers\SecurityEmploymentContractController;
use App\Http\Controllers\SiteSurveyInfoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'XSS', 'staff'])->group(function () {
    Route::get('marketing/handoff', [NewSiteHandoffController::class, 'index'])
        ->name('marketing.handoff.index');

    Route::post('site-survey-info/{site_survey_info}/accept-schedule', [SiteSurveyInfoController::class, 'acceptAndSchedule'])
        ->name('site-survey-info.accept-schedule');

    Route::post('site-survey-info/{site_survey_info}/submit-result', [SiteSurveyInfoController::class, 'submitResult'])
        ->name('site-survey-info.submit-result');

    Route::post('security-employment-contract/{id}/confirm-open-site', [SecurityEmploymentContractController::class, 'confirmAndOpenSite'])
        ->name('security-employment-contract.confirm-open-site');

    Route::post('client-user-assignment/{location}/mark-schedule-complete', [ClientUserAssignmentController::class, 'markScheduleComplete'])
        ->name('client-user-assignment.mark-schedule-complete');
});
