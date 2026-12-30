<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/


use App\Http\Controllers\Api\AttendanceController as ApiAttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GuardTypeController;
use App\Http\Controllers\Api\InternalController;
use App\Http\Controllers\Api\JobApplicationController;
use App\Http\Controllers\Api\SchedulingController;
use App\Http\Controllers\Api\NoticeBoardController;
use App\Http\Controllers\Api\IncidentController as ApiIncidentController;
use App\Http\Controllers\Api\ComplainantController as ApiComplainantController;
use App\Http\Controllers\Api\LeaveController as ApiLeaveController;
use App\Http\Controllers\Api\ResignationFormController as ApiResignationFormController;
use App\Http\Controllers\Api\StockRequisitionController as ApiStockRequisitionController;
use App\Http\Controllers\Api\StockBarcodeController as ApiStockBarcodeController;
use App\Http\Controllers\Api\PayRollController as ApiPayRollController;
use App\Http\Controllers\Api\SpotCheckController;
use App\Http\Controllers\Api\CheckInController as ApiCheckInController;
use App\Http\Controllers\Api\UserTimeAttendanceMobileController;
use App\Http\Controllers\Api\PatrolWorkMobileController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\WithdrawMoneyController as ApiWithdrawMoneyController;
use App\Http\Controllers\Api\AcceptTheDebtController as ApiAcceptTheDebtController;
use App\Http\Controllers\Api\ClientPortalController;
use App\Http\Controllers\Api\TrainingMobileController;
use App\Http\Controllers\Api\GuardDayOffController;
use App\Http\Controllers\ThaiAddressDataController;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);

Route::post('/job-application', [JobApplicationController::class, 'store']);
Route::get('/thai-address-data', ThaiAddressDataController::class);
Route::get('/guard-types', [GuardTypeController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/client-portal/profile', [ClientPortalController::class, 'profile']);
    Route::get('/client-portal/schedules', [ClientPortalController::class, 'schedules']);
    Route::get('/client-portal/schedules/{id}', [ClientPortalController::class, 'scheduleShow']);
    Route::get('/client-portal/dashboard', [ClientPortalController::class, 'dashboard']);
    Route::get('/client-portal/invoices', [ClientPortalController::class, 'invoices']);
    Route::get('/client-portal/invoices/{id}', [ClientPortalController::class, 'invoiceShow']);
    Route::get('/client-portal/receipts', [ClientPortalController::class, 'receipts']);
    Route::get('/client-portal/receipts/{id}', [ClientPortalController::class, 'receiptShow']);
    Route::get('/client-portal/incidents', [ClientPortalController::class, 'incidents']);
    Route::get('/client-portal/incidents/{id}', [ClientPortalController::class, 'incidentShow']);
    Route::get('/client-portal/notes', [ClientPortalController::class, 'notes']);
    Route::get('/client-portal/notes/{id}', [ClientPortalController::class, 'noteShow']);
    Route::get('/client-portal/spot-checks', [ClientPortalController::class, 'spotChecks']);
    Route::get('/client-portal/spot-checks/site-day-detail', [ClientPortalController::class, 'spotCheckSiteDayDetail']);
    Route::get('/client-portal/attendances', [ClientPortalController::class, 'attendances']);
    Route::get('/client-portal/attendances/{id}', [ClientPortalController::class, 'attendanceShow']);
    Route::get('/client-portal/overview', [ClientPortalController::class, 'overview']);
    Route::get('/client-portal/guard-activity', [ClientPortalController::class, 'guardActivityOverview']);
    Route::get('/client-portal/location-sites/{clientLocationId}/export-excel', [ClientPortalController::class, 'locationDetailExport']);
    Route::get('/client-portal/location-sites/{clientLocationId}', [ClientPortalController::class, 'locationDetailOverview']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/password', [AuthController::class, 'changePassword']);
    
    Route::get('/schedules', [SchedulingController::class, 'getGuardSchedules']);

    Route::post('/attendance/check-in', [ApiAttendanceController::class, 'checkIn']);
    Route::post('/attendance/check-out', [ApiAttendanceController::class, 'checkOut']);
    Route::get('/attendance/today-status', [ApiAttendanceController::class, 'todayStatus']);
    Route::get('/attendance/my-list', [ApiAttendanceController::class, 'myList']);
    Route::get('/attendance/my/{id}', [ApiAttendanceController::class, 'myShow']);

    Route::get('/attendance/manager/list', [ApiAttendanceController::class, 'managerList']);
    Route::get('/attendance/manager/clients', [ApiAttendanceController::class, 'managerClients']);
    Route::get('/attendance/manager/tracking', [ApiAttendanceController::class, 'managerTracking']);
    Route::get('/attendance/manager/available-replacement-guards', [ApiAttendanceController::class, 'managerAvailableReplacementGuards']);
    Route::post('/attendance/manager/replace-absent-guard', [ApiAttendanceController::class, 'managerReplaceAbsentGuard']);
    Route::get('/attendance/manager/{id}', [ApiAttendanceController::class, 'managerShow']);

    Route::get('/spot-check/today-spots', [SpotCheckController::class, 'todaySpots']);
    Route::get('/spot-check/today-checks', [SpotCheckController::class, 'todayChecks']);
    Route::post('/spot-check', [SpotCheckController::class, 'store']);
    Route::get('/spot-check/manager/list', [SpotCheckController::class, 'managerList']);
    Route::get('/spot-check/manager/site-day-detail', [SpotCheckController::class, 'managerSiteDayDetail']);

    Route::get('/check-in/locations', [ApiCheckInController::class, 'locations']);
    Route::get('/check-in/lineup-gate', [ApiCheckInController::class, 'lineupGate']);
    Route::get('/check-in/today-records', [ApiCheckInController::class, 'todayRecords']);
    Route::get('/check-in/location-totals', [ApiCheckInController::class, 'locationTotals']);
    Route::get('/check-in/location-member-breakdown', [ApiCheckInController::class, 'locationMemberBreakdown']);
    Route::post('/check-in', [ApiCheckInController::class, 'store']);
    Route::post('/check-in/lineup-photo', [ApiCheckInController::class, 'lineupPhoto']);

    Route::get('/assignment-attendance/today', [UserTimeAttendanceMobileController::class, 'today']);
    Route::post('/assignment-attendance/start-from-assignment', [UserTimeAttendanceMobileController::class, 'startFromAssignment']);
    Route::post('/assignment-attendance/check-in', [UserTimeAttendanceMobileController::class, 'checkIn']);
    Route::post('/assignment-attendance/check-out', [UserTimeAttendanceMobileController::class, 'checkOut']);

    Route::get('/patrol-work/mobile/today', [PatrolWorkMobileController::class, 'today']);
    Route::get('/patrol-work/mobile/history', [PatrolWorkMobileController::class, 'history']);
    Route::get('/patrol-work/mobile/history/{date}', [PatrolWorkMobileController::class, 'historyDay'])
        ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
    Route::post('/patrol-work/mobile/assignments/{id}/accept', [PatrolWorkMobileController::class, 'acceptAssignment'])->whereNumber('id');
    Route::post('/patrol-work/mobile/check-in', [PatrolWorkMobileController::class, 'checkIn']);
    Route::post('/patrol-work/mobile/check-out', [PatrolWorkMobileController::class, 'checkOut']);

    // กระดิ่งแจ้งเตือน ใช้ข้อมูลและสถานะอ่านชุดเดียวกับเว็บ
    Route::get('/notifications', [\App\Http\Controllers\Api\UserNotificationMobileController::class, 'index']);
    Route::get('/notifications/unread-count', [\App\Http\Controllers\Api\UserNotificationMobileController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\Api\UserNotificationMobileController::class, 'markAllRead']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\UserNotificationMobileController::class, 'markRead'])->whereNumber('id');

    // Patrol Site Survey (v24 Cross-Department Workflow — Mobile)
    Route::get('/patrol-surveys', [\App\Http\Controllers\Api\PatrolSiteSurveyMobileController::class, 'index']);
    Route::get('/patrol-surveys/{id}', [\App\Http\Controllers\Api\PatrolSiteSurveyMobileController::class, 'show'])->whereNumber('id');
    Route::post('/patrol-surveys/{id}/accept', [\App\Http\Controllers\Api\PatrolSiteSurveyMobileController::class, 'accept'])->whereNumber('id');
    Route::post('/patrol-surveys/{id}/draft', [\App\Http\Controllers\Api\PatrolSiteSurveyMobileController::class, 'saveDraft'])->whereNumber('id');
    Route::post('/patrol-surveys/{id}/submit', [\App\Http\Controllers\Api\PatrolSiteSurveyMobileController::class, 'submit'])->whereNumber('id');

    Route::get('/notes', [NoticeBoardController::class, 'index']);
    Route::get('/notes/{id}', [NoticeBoardController::class, 'show']);
    Route::post('/notes', [NoticeBoardController::class, 'store']);
    Route::put('/notes/{id}', [NoticeBoardController::class, 'update']);
    Route::delete('/notes/{id}', [NoticeBoardController::class, 'destroy']);

    Route::post('/leave/submit', [ApiLeaveController::class, 'submit']);
    Route::get('/leave/history', [ApiLeaveController::class, 'history']);
    Route::get('/leave/my-guard-details', [ApiLeaveController::class, 'myGuardDetails']);

    Route::post('/resignation-form/submit', [ApiResignationFormController::class, 'submit']);
    Route::get('/resignation-form/history', [ApiResignationFormController::class, 'history']);
    Route::get('/resignation-form/my-details', [ApiResignationFormController::class, 'myDetails']);
    Route::get('/resignation-form/{id}', [ApiResignationFormController::class, 'show'])->whereNumber('id');

    Route::get('/guard/day-off', [GuardDayOffController::class, 'index']);
    Route::get('/guard/day-off/{entry}', [GuardDayOffController::class, 'show'])->whereNumber('entry');
    Route::post('/guard/day-off', [GuardDayOffController::class, 'store']);
    Route::put('/guard/day-off/{entry}', [GuardDayOffController::class, 'update'])->whereNumber('entry');
    Route::delete('/guard/day-off/{entry}', [GuardDayOffController::class, 'destroy'])->whereNumber('entry');

    Route::middleware('api.locale')->group(function () {
        Route::get('/stock-requisition/form-data', [ApiStockRequisitionController::class, 'formData']);
        Route::post('/stock-requisition/submit', [ApiStockRequisitionController::class, 'submit']);
        Route::get('/stock-requisition/deduction-preview', [ApiStockRequisitionController::class, 'deductionPreview']);
        Route::get('/stock-requisition/history', [ApiStockRequisitionController::class, 'history']);
        Route::get('/stock-requisition/{id}', [ApiStockRequisitionController::class, 'show']);
        Route::post('/stock-requisition/{id}/resubmit', [ApiStockRequisitionController::class, 'submit']);
        Route::post('/stock-requisition/{id}/upload-received', [ApiStockRequisitionController::class, 'uploadReceived']);
        Route::post('/stock-requisition/{id}/receive', [ApiStockRequisitionController::class, 'receive']);
        Route::post('/stock-requisition/{id}/confirm-receipt', [ApiStockRequisitionController::class, 'confirmReceipt']);
        Route::post('/stock-requisition/{id}/report-discrepancy', [ApiStockRequisitionController::class, 'reportDiscrepancy']);

        Route::get('/stock-requisition/manager/list', [ApiStockRequisitionController::class, 'managerList']);
        Route::get('/stock-requisition/manager/{id}', [ApiStockRequisitionController::class, 'managerShow']);
        Route::post('/stock-requisition/manager/{id}/approve', [ApiStockRequisitionController::class, 'managerApprove']);
        // แอปรุ่นเก่าที่ค้างในแคชจะได้ข้อความให้ลงลายเซ็น แทนการอนุมัติด้วยไฟล์แนบ
        Route::post('/stock-requisition/manager/{id}/upload-signed', [ApiStockRequisitionController::class, 'managerApprove']);
        Route::post('/stock-requisition/manager/{id}/disburse', [ApiStockRequisitionController::class, 'managerDisburse']);
        Route::post('/stock-requisition/manager/{id}/confirm-receipt', [ApiStockRequisitionController::class, 'confirmReceipt']);
        Route::post('/stock-requisition/manager/{id}/report-discrepancy', [ApiStockRequisitionController::class, 'reportDiscrepancy']);

        Route::get('/stock-barcode/lookup', [ApiStockBarcodeController::class, 'lookup']);
        Route::post('/stock-barcode/action', [ApiStockBarcodeController::class, 'scanAction']);

        // ข้อ 15: พนักงานขายคืนชุดผ่านแอปมือถือ (วางเส้นทางคงที่ก่อน {id})
        Route::get('/uniform-return/eligible-items', [\App\Http\Controllers\Api\UniformReturnController::class, 'eligibleItems']);
        Route::get('/uniform-return/my', [\App\Http\Controllers\Api\UniformReturnController::class, 'myRequests']);
        Route::post('/uniform-return', [\App\Http\Controllers\Api\UniformReturnController::class, 'store']);
        Route::get('/uniform-return/{id}', [\App\Http\Controllers\Api\UniformReturnController::class, 'show'])->whereNumber('id');
        Route::post('/uniform-return/{id}/agreement', [\App\Http\Controllers\Api\UniformReturnController::class, 'agreement'])->whereNumber('id');
        Route::post('/uniform-return/{id}/resubmit', [\App\Http\Controllers\Api\UniformReturnController::class, 'resubmit'])->whereNumber('id');
        Route::post('/uniform-return/{id}/acknowledge-return', [\App\Http\Controllers\Api\UniformReturnController::class, 'acknowledgeReturn'])->whereNumber('id');
    });

    Route::get('/payroll/history', [ApiPayRollController::class, 'history']);
    Route::get('/payroll/{id}', [ApiPayRollController::class, 'show']);

    Route::get('/withdraw-money/history', [ApiWithdrawMoneyController::class, 'history']);
    Route::get('/withdraw-money/check-eligibility', [ApiWithdrawMoneyController::class, 'checkEligibility']);
    Route::get('/withdraw-money/allowed-dates', [ApiWithdrawMoneyController::class, 'allowedWithdrawDates']);
    Route::get('/withdraw-money/form-options', [ApiWithdrawMoneyController::class, 'formOptions']);
    Route::post('/withdraw-money', [ApiWithdrawMoneyController::class, 'store']);
    Route::get('/withdraw-money/manager/list', [ApiWithdrawMoneyController::class, 'managerList']);
    Route::get('/withdraw-money/manager/{id}', [ApiWithdrawMoneyController::class, 'managerShow']);
    Route::put('/withdraw-money/manager/{id}/status', [ApiWithdrawMoneyController::class, 'managerUpdateStatus']);
    Route::get('/withdraw-money/{id}', [ApiWithdrawMoneyController::class, 'show']);

    Route::get('/accept-the-debt/history', [ApiAcceptTheDebtController::class, 'history']);
    Route::get('/accept-the-debt/manager/list', [ApiAcceptTheDebtController::class, 'managerList']);
    Route::get('/accept-the-debt/manager/form-data', [ApiAcceptTheDebtController::class, 'managerFormData']);
    Route::get('/accept-the-debt/manager/guard-details/{guardId}', [ApiAcceptTheDebtController::class, 'managerGuardDetails']);
    Route::post('/accept-the-debt/manager/store', [ApiAcceptTheDebtController::class, 'managerStore']);
    Route::put('/accept-the-debt/manager/{id}', [ApiAcceptTheDebtController::class, 'managerUpdate']);
    Route::delete('/accept-the-debt/manager/{id}', [ApiAcceptTheDebtController::class, 'managerDestroy']);
    Route::get('/accept-the-debt/manager/{id}', [ApiAcceptTheDebtController::class, 'managerShow']);
    Route::get('/accept-the-debt/{id}', [ApiAcceptTheDebtController::class, 'show']);

    Route::get('/payroll/manager/list', [ApiPayRollController::class, 'managerList']);
    Route::get('/payroll/manager/form-data', [ApiPayRollController::class, 'managerFormData']);
    Route::post('/payroll/manager/store', [ApiPayRollController::class, 'managerStore']);
    Route::get('/payroll/manager/{id}', [ApiPayRollController::class, 'managerShow']);
    Route::put('/payroll/manager/{id}/slip', [ApiPayRollController::class, 'managerUpdateSlip']);
    Route::put('/payroll/manager/{id}/status', [ApiPayRollController::class, 'managerUpdateStatus']);
    Route::get('/leave/list', [ApiLeaveController::class, 'index']);
    Route::put('/leave/{id}/approve', [ApiLeaveController::class, 'approve']);
    Route::put('/leave/{id}/reject', [ApiLeaveController::class, 'reject']);
    Route::get('/leave/available-replacement-guards', [ApiLeaveController::class, 'availableReplacementGuards']);
    Route::post('/leave/replace-for-leave', [ApiLeaveController::class, 'replaceForLeave']);

    Route::get('/incident/clients', [ApiIncidentController::class, 'clients']);
    Route::post('/incident/submit', [ApiIncidentController::class, 'submit']);
    Route::get('/incident/history', [ApiIncidentController::class, 'history']);
    Route::get('/incident/list', [ApiIncidentController::class, 'index']);
    Route::get('/incident/{id}', [ApiIncidentController::class, 'show']);

    Route::get('/complainant/form-data', [ApiComplainantController::class, 'formData']);
    Route::post('/complainant/store', [ApiComplainantController::class, 'store']);
    Route::get('/complainant/list', [ApiComplainantController::class, 'index']);
    Route::put('/complainant/{id}/status', [ApiComplainantController::class, 'updateStatus']);
    Route::get('/complainant/{id}', [ApiComplainantController::class, 'show']);

    Route::post('/line/connect-token', [AuthController::class, 'lineConnectToken']);
    Route::delete('/line/disconnect', [AuthController::class, 'lineDisconnect']);

    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('/dashboard/expense-by-month', [DashboardController::class, 'expenseByMonth']);

    Route::get('/dashboard/super-admin/stats', [DashboardController::class, 'superAdminStats']);
    Route::get('/dashboard/super-admin/expense-by-month', [DashboardController::class, 'superAdminExpenseByMonth']);

    Route::get('/job-applications', [JobApplicationController::class, 'index']);
    Route::get('/job-applications/{id}', [JobApplicationController::class, 'show']);
    Route::put('/job-applications/{id}/approve', [JobApplicationController::class, 'approve']);
    Route::put('/job-applications/{id}/reject', [JobApplicationController::class, 'reject']);

    Route::get('/super-admin/job-applications', [JobApplicationController::class, 'superAdminIndex']);
    Route::get('/super-admin/job-applications/{id}', [JobApplicationController::class, 'superAdminShow']);
    Route::put('/super-admin/job-applications/{id}/approve', [JobApplicationController::class, 'superAdminApprove']);
    Route::put('/super-admin/job-applications/{id}/reject', [JobApplicationController::class, 'superAdminReject']);

    Route::get('/super-admin/leave/list', [ApiLeaveController::class, 'superAdminIndex']);
    Route::put('/super-admin/leave/{id}/approve', [ApiLeaveController::class, 'superAdminApprove']);
    Route::put('/super-admin/leave/{id}/reject', [ApiLeaveController::class, 'superAdminReject']);

    Route::get('/super-admin/incident/list', [ApiIncidentController::class, 'superAdminIndex']);
    Route::get('/super-admin/incident/{id}', [ApiIncidentController::class, 'superAdminShow']);

    Route::get('/super-admin/complainant/list', [ApiComplainantController::class, 'superAdminIndex']);
    Route::get('/super-admin/complainant/{id}', [ApiComplainantController::class, 'superAdminShow']);

    Route::get('/super-admin/notes', [NoticeBoardController::class, 'superAdminIndex']);
    Route::post('/super-admin/notes', [NoticeBoardController::class, 'superAdminStore']);
    Route::put('/super-admin/notes/{id}', [NoticeBoardController::class, 'superAdminUpdate']);
    Route::delete('/super-admin/notes/{id}', [NoticeBoardController::class, 'superAdminDestroy']);

    Route::prefix('training')->group(function () {
        Route::get('/my-enrollments', [TrainingMobileController::class, 'myEnrollments']);
        Route::get('/history', [TrainingMobileController::class, 'history']);
        Route::get('/courses/{courseId}', [TrainingMobileController::class, 'showCourse']);
        Route::get('/courses/{courseId}/attempts', [TrainingMobileController::class, 'myAttemptsForCourse']);
        Route::get('/courses/{courseId}/contents', [TrainingMobileController::class, 'courseContents']);
        Route::post('/courses/{courseId}/contents/complete', [TrainingMobileController::class, 'completeContent']);
        Route::post('/courses/{courseId}/attempts', [TrainingMobileController::class, 'startAttempt']);
        Route::post('/attempts/{attemptId}/answers', [TrainingMobileController::class, 'storeAnswers']);
        Route::post('/attempts/{attemptId}/submit', [TrainingMobileController::class, 'submitAttempt']);
        Route::get('/attempts/{attemptId}/result', [TrainingMobileController::class, 'attemptResult']);
    });
});

Route::prefix('internal')->middleware('internal.token')->group(function () {
    Route::match(['get', 'post'], '/health', [InternalController::class, 'health']);
    Route::match(['get', 'post'], '/attendance-reminder', [InternalController::class, 'attendanceReminder']);
    Route::match(['get', 'post'], '/late-absent-notify', [InternalController::class, 'lateAbsentNotify']);
    Route::match(['get', 'post'], '/database-backup', [InternalController::class, 'databaseBackup']);
    Route::match(['get', 'post'], '/marketing-followup-alerts', [InternalController::class, 'marketingFollowupAlerts']);
    Route::match(['get', 'post'], '/executive-line-digest', [InternalController::class, 'executiveLineDigest']);
    Route::match(['get', 'post'], '/sync-role-delegations', [InternalController::class, 'syncRoleDelegations']);
});
