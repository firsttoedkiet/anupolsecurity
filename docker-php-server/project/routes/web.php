<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\AuthPageController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\VoidManageController;
use App\Http\Controllers\OverviewMapController;
use App\Http\Controllers\ComplainantattAchmentController;
use App\Http\Controllers\ComplainantController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\NoticeBoardController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractSettingsController;
use App\Http\Controllers\ContractUserController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\DutyTimeController;
use App\Http\Controllers\DutyTimeTypeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FAQController;
use App\Http\Controllers\GeneralSettingsController;
use App\Http\Controllers\DocumentSettingsController;
use App\Http\Controllers\GuardController;
use App\Http\Controllers\GuardTypeController;
use App\Http\Controllers\HomePageController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\ApprovalDelegateController;
use App\Http\Controllers\ApprovalInboxController;
use App\Http\Controllers\ApprovalMatrixController;
use App\Http\Controllers\LineBudgetController;
use App\Http\Controllers\RoleDelegationController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceNewController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\CreditNoteTaxInvoiceController;
use App\Http\Controllers\ReceiptReportController;
use App\Http\Controllers\ProfitLossController;
use App\Http\Controllers\EquipmentPurchaseReportController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\AssessmentFormController;
use App\Http\Controllers\PerformanceAssessmentController;
use App\Http\Controllers\SatisfactionAssessmentController;
use App\Http\Controllers\SatisfactionAssessmentSettingsController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\ThaiAddressDataController;
use App\Http\Controllers\WebsiteQuoteRequestController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OTPController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ParameterZoneController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayRollController;
use App\Http\Controllers\PayrollMonthlySummaryController;
use App\Http\Controllers\UserPayrollController;
use App\Http\Controllers\PayrollReportController;
use App\Http\Controllers\TrainingCourseController;
use App\Http\Controllers\TrainingManualGradingController;
use App\Http\Controllers\TrainingReportController;
use App\Http\Controllers\WithdrawMoneyController;
use App\Http\Controllers\ReserveMoneyController;
use App\Http\Controllers\SchedulingController;
use App\Http\Controllers\ClientUserAssignmentController;
use App\Http\Controllers\UserAssignmentAttendanceTrackingController;
use App\Http\Controllers\UserTimeAttendanceController;
use App\Http\Controllers\DayOffController;
use App\Http\Controllers\SpotCheckReportController;
use App\Http\Controllers\PatrolWorkController;
use App\Http\Controllers\PatrolWorkAssignmentController;
use App\Http\Controllers\SecurityEmploymentContractController;
use App\Http\Controllers\EmploymentConfirmationController;
use App\Http\Controllers\AssetHandoverController;
use App\Http\Controllers\AuditChecklistController;
use App\Http\Controllers\AuditChecklistQuestionController;
use App\Http\Controllers\ObjectiveReportController;
use App\Http\Controllers\DocumentRequestController;
use App\Http\Controllers\PurchaseTaxReportController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockControlController;
use App\Http\Controllers\CalibrationHistoryController;
use App\Http\Controllers\VendorEvaluationRecordController;
use App\Http\Controllers\GlobalSearchController;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

require __DIR__ . '/auth.php';

Route::get('/mobile/{any?}', function () {
    $indexPath = public_path('index.html');
    if (! is_readable($indexPath)) {
        abort(404);
    }

    return response(file_get_contents($indexPath), 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
    ]);
})->where('any', '.*');


Route::get('/', function () {
    return redirect()->route('login');
})->middleware(['XSS']);
Route::get('home', [HomeController::class, 'index'])->name('home')->middleware(['XSS']);
Route::get('dashboard', [HomeController::class, 'index'])->name('dashboard')->middleware(['XSS']);

// TOR SYS-19: health endpoint (public, ไม่มี auth/XSS middleware — ให้ container healthcheck ยิงตรง)
Route::get('up', \App\Http\Controllers\HealthController::class)->name('health');

Route::middleware(['auth', 'XSS'])->group(function (): void {
    Route::get('global-search', [GlobalSearchController::class, 'index'])->name('global-search.index');
    Route::get('global-search.json', [GlobalSearchController::class, 'json'])->name('global-search.json');
});

// สลับบัญชีชั่วคราวสำหรับ super admin เท่านั้น (ทางลัด support — ใช้ route('impersonate') ของ lab404 เป็นหลักได้)
Route::get('setauth/{id}', function ($id) {
    abort_unless(\Auth::check() && \Auth::user()->canImpersonate(), 403);
    $user = App\Models\User::where('is_active', 1)->find($id);
    abort_unless($user !== null, 404);
    \Auth::login($user);

    return redirect()->route('home');
})->middleware(['auth', 'XSS'])->name('setauth');

//-------------------------------User-------------------------------------------

Route::get('users/import/template', [UserController::class, 'importTemplate'])->middleware(['auth', 'XSS'])->name('users.import.template');
Route::post('users/import', [UserController::class, 'import'])->middleware(['auth', 'XSS'])->name('users.import');
Route::get('users/export/excel', [UserController::class, 'exportExcel'])->middleware(['auth', 'XSS'])->name('users.export.excel');
Route::resource('users', UserController::class)->middleware(['auth', 'XSS']);

Route::get('login/otp', [OTPController::class, 'show'])->name('otp.show')->middleware(['XSS']);
Route::post('login/otp', [OTPController::class, 'check'])->name('otp.check')->middleware(['XSS']);
Route::get('login/2fa/disable', [OTPController::class, 'disable'])->name('2fa.disable')->middleware(['XSS']);
Route::get('email-verification/{token}', [VerifyEmailController::class, 'verifyEmail'])->name('email-verification')->middleware(['XSS']);

/** ลูกค้าเปิดหน้าพิมพ์สัญญา (เดียวกับ BO) ผ่านลิงก์ลงนามจาก API — ไม่ต้องล็อกอินพนักงาน */
Route::get('client-portal/security-employment-contract/{id}/print', [SecurityEmploymentContractController::class, 'printClientPortalSigned'])
    ->name('client-portal.security-employment-contract.print')
    ->middleware(['signed', 'XSS']);

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {
        //-------------------------------Subscription-------------------------------------------
        Route::resource('subscriptions', SubscriptionController::class);
        Route::get('coupons/history', [CouponController::class, 'history'])->name('coupons.history');
        Route::delete('coupons/history/{id}/destroy', [CouponController::class, 'historyDestroy'])->name('coupons.history.destroy');
        Route::get('coupons/apply', [CouponController::class, 'apply'])->name('coupons.apply');
        Route::resource('coupons', CouponController::class);
        Route::get('subscription/transaction', [SubscriptionController::class, 'transaction'])->name('subscription.transaction');

        //-------------------------------Subscription Payment-------------------------------------------
        Route::post('subscription/{id}/stripe/payment', [SubscriptionController::class, 'stripePayment'])->name('subscription.stripe.payment');

        //-------------------------------Line Connect Prompt (after login)-------------------------------------------
        Route::get('auth/line/prompt', [App\Http\Controllers\SocialAuthController::class, 'showLineConnectPrompt'])->name('auth.line.prompt');
        Route::get('auth/line/skip', [App\Http\Controllers\SocialAuthController::class, 'skipLineConnect'])->name('auth.line.skip');
        Route::get('auth/line/confirm', [App\Http\Controllers\SocialAuthController::class, 'showLineConfirmDuplicate'])->name('auth.line.confirm');
        Route::post('auth/line/confirm', [App\Http\Controllers\SocialAuthController::class, 'confirmLineConnection'])->name('auth.line.confirm.submit');
        Route::post('auth/line/cancel', [App\Http\Controllers\SocialAuthController::class, 'cancelLineConnection'])->name('auth.line.cancel');

        //-------------------------------Settings-------------------------------------------
        Route::get('settings', [SettingController::class, 'index'])->name('setting.index');
        Route::get('general-settings', [GeneralSettingsController::class, 'index'])->name('general-settings.index');
        Route::post('general-settings', [GeneralSettingsController::class, 'store'])->name('general-settings.store');
        Route::get('document-settings', [DocumentSettingsController::class, 'index'])->name('document-settings.index');
        Route::post('document-settings', [DocumentSettingsController::class, 'store'])->name('document-settings.store');
        Route::get('document-settings/layout/{key}', [DocumentSettingsController::class, 'editLayout'])->name('document-settings.layout.edit');
        Route::post('document-settings/layout/{key}', [DocumentSettingsController::class, 'storeLayout'])->name('document-settings.layout.store');
        Route::get('document-settings/preview/{key}', [DocumentSettingsController::class, 'previewPrint'])->name('document-settings.preview');

        Route::post('settings/account', [SettingController::class, 'accountData'])->name('setting.account');
        Route::delete('settings/account/delete', [SettingController::class, 'accountDelete'])->name('setting.account.delete');
        Route::post('settings/password', [SettingController::class, 'passwordData'])->name('setting.password');
        Route::post('settings/general', [SettingController::class, 'generalData'])->name('setting.general');
        Route::post('settings/smtp', [SettingController::class, 'smtpData'])->name('setting.smtp');
        Route::get('settings/smtp-test', [SettingController::class, 'smtpTest'])->name('setting.smtp.test');
        Route::post('settings/smtp-test', [SettingController::class, 'smtpTestMailSend'])->name('setting.smtp.testing');
        Route::post('settings/payment', [SettingController::class, 'paymentData'])->name('setting.payment');
        Route::post('settings/site-seo', [SettingController::class, 'siteSEOData'])->name('setting.site.seo');
        Route::post('settings/google-recaptcha', [SettingController::class, 'googleRecaptchaData'])->name('setting.google.recaptcha');
        Route::post('settings/google-maps', [SettingController::class, 'googleMapsData'])->name('setting.google.maps');
        Route::post('settings/company', [SettingController::class, 'companyData'])->name('setting.company');
        Route::post('settings/2fa', [SettingController::class, 'twofaEnable'])->name('setting.twofa.enable');

        Route::get('footer-setting', [SettingController::class, 'footerSetting'])->name('footerSetting');
        Route::post('settings/footer', [SettingController::class, 'footerData'])->name('setting.footer');

        Route::get('language/{lang}', [SettingController::class, 'lanquageChange'])->name('language.change');
        Route::post('theme/settings', [SettingController::class, 'themeSettings'])->name('theme.settings');

        Route::post('settings/twilio', [SettingController::class, 'twilio'])->name('setting.twilio');
        Route::post('settings/contract', [SettingController::class, 'Contract'])->name('setting.contract');
        Route::post('settings/warehouse', [SettingController::class, 'warehouseData'])->name('setting.warehouse');
        Route::post('settings/marketing', [SettingController::class, 'marketingData'])->name('setting.marketing');

        //-------------------------------Role & Permissions-------------------------------------------
        Route::resource('permission', PermissionController::class);
        Route::get('role/{id}/assigned-users', [RoleController::class, 'assignedUsers'])->name('role.assigned-users');
        Route::resource('role', RoleController::class);

        //-------------------------------Note-------------------------------------------
        Route::resource('note', NoticeBoardController::class);

        Route::get('training/report', [TrainingReportController::class, 'index'])->name('training.report.index');
        Route::post('training/courses/{course}/duplicate', [TrainingCourseController::class, 'duplicate'])->name('training.courses.duplicate');
        Route::post('training/courses/{course}/assignment', [TrainingCourseController::class, 'updateAssignment'])->name('training.courses.assignment');
        Route::get('training/courses/{course}/contents/{content}/edit', [TrainingCourseController::class, 'editContent'])->name('training.courses.contents.edit');
        Route::get('training/courses/{course}/contents/{content}/preview', [TrainingCourseController::class, 'previewContent'])->name('training.courses.contents.preview');
        Route::post('training/courses/{course}/contents/{content}/move', [TrainingCourseController::class, 'moveContent'])->name('training.courses.contents.move');
        Route::post('training/courses/{course}/contents', [TrainingCourseController::class, 'storeContent'])->name('training.courses.contents.store');
        Route::put('training/courses/{course}/contents/{content}', [TrainingCourseController::class, 'updateContent'])->name('training.courses.contents.update');
        Route::delete('training/courses/{course}/contents/{content}', [TrainingCourseController::class, 'destroyContent'])->name('training.courses.contents.destroy');
        Route::post('training/courses/{course}/questions', [TrainingCourseController::class, 'storeQuestion'])->name('training.courses.questions.store');
        Route::put('training/courses/{course}/questions/{question}', [TrainingCourseController::class, 'updateQuestion'])->name('training.courses.questions.update');
        Route::delete('training/courses/{course}/questions/{question}', [TrainingCourseController::class, 'destroyQuestion'])->name('training.courses.questions.destroy');
        Route::get('training/manual-grading/{attempt}', [TrainingManualGradingController::class, 'show'])->name('training.manual-grading.show');
        Route::post('training/manual-grading/{attempt}', [TrainingManualGradingController::class, 'update'])->name('training.manual-grading.update');
        Route::resource('training/courses', TrainingCourseController::class)->names([
            'index' => 'training.courses.index',
            'create' => 'training.courses.create',
            'store' => 'training.courses.store',
            'show' => 'training.courses.show',
            'edit' => 'training.courses.edit',
            'update' => 'training.courses.update',
            'destroy' => 'training.courses.destroy',
        ]);

        //-------------------------------Contact-------------------------------------------
        Route::resource('contact', ContactController::class);

        //-------------------------------Void / Restore (TOR SYS-03)-------------------------------------------
        Route::get('void-manage', [VoidManageController::class, 'index'])->name('void-manage.index');
        Route::post('void-manage/{module}/{id}/void', [VoidManageController::class, 'void'])->name('void-manage.void');
        Route::post('void-manage/{module}/{id}/restore', [VoidManageController::class, 'restore'])->name('void-manage.restore');

        //-------------------------------Approval engine (TOR SYS-04)-------------------------------------------
        Route::get('approval-inbox', [ApprovalInboxController::class, 'index'])->name('approval-inbox.index');
        Route::post('approval-inbox/{module}/{id}/decision', [ApprovalInboxController::class, 'decide'])->name('approval-inbox.decide');
        Route::get('approval-matrix', [ApprovalMatrixController::class, 'index'])->name('approval-matrix.index');
        Route::post('approval-matrix', [ApprovalMatrixController::class, 'store'])->name('approval-matrix.store');
        Route::delete('approval-matrix/{id}', [ApprovalMatrixController::class, 'destroy'])->name('approval-matrix.destroy');
        Route::get('approval-delegate', [ApprovalDelegateController::class, 'index'])->name('approval-delegate.index');
        Route::post('approval-delegate', [ApprovalDelegateController::class, 'store'])->name('approval-delegate.store');
        Route::delete('approval-delegate/{id}', [ApprovalDelegateController::class, 'destroy'])->name('approval-delegate.destroy');

        // Feedback #22: มอบหมายบทบาทชั่วคราว
        Route::middleware('staff')->prefix('role-delegation')->name('role-delegation.')->group(function () {
            Route::get('/', [RoleDelegationController::class, 'index'])->name('index');
            Route::post('/', [RoleDelegationController::class, 'store'])->name('store');
            Route::post('switch-context', [RoleDelegationController::class, 'switchContext'])->name('switch-context');
            Route::post('{id}/approve', [RoleDelegationController::class, 'approve'])->whereNumber('id')->name('approve');
            Route::post('{id}/reject', [RoleDelegationController::class, 'reject'])->whereNumber('id')->name('reject');
            Route::post('{id}/revoke', [RoleDelegationController::class, 'revoke'])->whereNumber('id')->name('revoke');
        });

        //-------------------------------LINE Budget (TOR SYS-15)-------------------------------------------
        Route::get('line-budget', [LineBudgetController::class, 'index'])->name('line-budget.index');
        Route::post('line-budget', [LineBudgetController::class, 'update'])->name('line-budget.update');
        Route::post('line-budget/alert-levels', [LineBudgetController::class, 'updateAlertLevels'])->name('line-budget.alert-levels');
        Route::post('line-budget/executive', [LineBudgetController::class, 'updateExecutive'])->name('line-budget.executive');
        Route::post('line-budget/saving-mode', [LineBudgetController::class, 'savingMode'])->name('line-budget.saving-mode');
        Route::post('line-budget/test', [LineBudgetController::class, 'sendTest'])->middleware('throttle:3,1')->name('line-budget.test');

        //-------------------------------Background export (TOR SYS-06)-------------------------------------
        Route::post('dashboard/widgets', [HomeController::class, 'saveWidgets'])->name('dashboard.widgets.save');
        Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
        Route::post('exports/{module}', [ExportController::class, 'start'])->name('exports.start');
        Route::get('exports/{id}/download', [ExportController::class, 'download'])->middleware('signed')->name('exports.download');

        //-------------------------------logged History-------------------------------------------
        // Audit logs are immutable (TOR SYS-07): delete routes intentionally removed.
        Route::get('logged/history', [UserController::class, 'loggedHistory'])->name('logged.history');
        Route::get('logged/model-audits', [\App\Http\Controllers\ModelAuditController::class, 'index'])->name('model-audits.index');
        Route::get('logged/model-audits/{id}', [\App\Http\Controllers\ModelAuditController::class, 'show'])->where('id', '[0-9]+')->name('model-audits.show');
        Route::get('documents', [\App\Http\Controllers\DocumentCenterController::class, 'index'])->name('documents.index');
        Route::get('documents/file', [\App\Http\Controllers\DocumentCenterController::class, 'download'])->middleware('signed')->name('documents.download');
        Route::get('documents/history', [\App\Http\Controllers\DocumentCenterController::class, 'history'])->middleware('signed')->name('documents.history');
        Route::get('documents/version', [\App\Http\Controllers\DocumentCenterController::class, 'versionDownload'])->middleware('signed')->name('documents.version-download');

        //-------------------------------Plan Payment-------------------------------------------
        Route::post('subscription/{id}/bank-transfer', [PaymentController::class, 'subscriptionBankTransfer'])->name('subscription.bank.transfer');
        Route::get('subscription/{id}/bank-transfer/action/{status}', [PaymentController::class, 'subscriptionBankTransferAction'])->name('subscription.bank.transfer.action');
        Route::post('subscription/{id}/paypal', [PaymentController::class, 'subscriptionPaypal'])->name('subscription.paypal');
        Route::get('subscription/{id}/paypal/{status}', [PaymentController::class, 'subscriptionPaypalStatus'])->name('subscription.paypal.status');
        Route::post('subscription/{id}/{user_id}/manual-assign-package', [PaymentController::class, 'subscriptionManualAssignPackage'])->name('subscription.manual_assign_package');
        Route::get('subscription/flutterwave/{sid}/{tx_ref}', [PaymentController::class, 'subscriptionFlutterwave'])->name('subscription.flutterwave');
        Route::post('/subscription-pay-with-paystack', [PaymentController::class, 'subscriptionPayWithPaystack'])->name('subscription.pay.with.paystack')->middleware(['auth', 'XSS']);
        Route::get('/subscription/paystack/{pay_id}/{plan_id}', [PaymentController::class, 'getsubscriptionsPaymentStatus'])->name('subscription.paystack');

        //-------------------------------Notification-------------------------------------------
        Route::resource('notification', NotificationController::class);

        //-------------------------------FAQ-------------------------------------------
        Route::resource('FAQ', FAQController::class);

        //-------------------------------Home Page-------------------------------------------
        Route::resource('homepage', HomePageController::class);

        //-------------------------------FAQ-------------------------------------------
        Route::resource('pages', PageController::class);

        //-------------------------------Auth page-------------------------------------------
        Route::resource('authPage', AuthPageController::class);

        //-------------------------------Guard-------------------------------------------
        Route::resource('guard', GuardController::class);
        Route::resource('guard-type', GuardTypeController::class);
        Route::get('guard/import/template', [GuardController::class, 'importTemplate'])->name('guard.import.template');
        Route::post('guard/import', [GuardController::class, 'import'])->name('guard.import');
        Route::get('guard/export/excel', [GuardController::class, 'exportExcel'])->name('guard.export.excel');
        Route::get('guard/{id}/training/create', [GuardController::class, 'trainingCreate'])->name('guard.training.create');
        Route::post('guard/{id}/training/store', [GuardController::class, 'trainingStore'])->name('guard.training.store');
        Route::delete('guard/{id}/training/{tid}/destroy', [GuardController::class, 'trainingDestroy'])->name('guard.training.destroy');

        Route::get('guard/{id}/arms/create', [GuardController::class, 'armsCreate'])->name('guard.arms.create');
        Route::post('guard/{id}/arms/store', [GuardController::class, 'armsStore'])->name('guard.arms.store');
        Route::delete('guard/{id}/arms/{tid}/destroy', [GuardController::class, 'armsDestroy'])->name('guard.arms.destroy');

        Route::get('guard/{id}/availability/create', [GuardController::class, 'availabilityCreate'])->name('guard.availability.create');
        Route::post('guard/{id}/availability/store', [GuardController::class, 'availabilityStore'])->name('guard.availability.store');
        Route::get('guard/{id}/history-document', [GuardController::class, 'historyDocument'])->name('guard.history-document');

        //-------------------------------Client-------------------------------------------
        Route::get('client/import/template', [ClientController::class, 'importTemplate'])->name('client.import.template');
        Route::post('client/import', [ClientController::class, 'import'])->name('client.import');
        Route::get('client/export/excel', [ClientController::class, 'exportExcel'])->name('client.export.excel');
        Route::get('overview-map', [OverviewMapController::class, 'index'])->name('overview-map.index');
        Route::resource('client', ClientController::class);

        //-------------------------------Incidents-------------------------------------------
        Route::resource('incident', IncidentController::class);

        //-------------------------------Duty Type-------------------------------------------
        Route::resource('duty-type', DutyTimeTypeController::class);

        //-------------------------------Parameter Zone (กำหนดโซน)-------------------------------------------
        Route::get('parameter-zone/browse', [ParameterZoneController::class, 'browse'])->name('parameter-zone.browse');
        Route::get('parameter-zone/guard-activity', [ParameterZoneController::class, 'guardActivity'])->name('parameter-zone.guard-activity');
        Route::get('parameter-zone/client-location/{client_location}', [ParameterZoneController::class, 'clientLocationShow'])->name('parameter-zone.client-location.show');
        Route::resource('parameter-zone', ParameterZoneController::class);

        //-------------------------------Assessment Form-------------------------------------------
        Route::resource('assessment-form', AssessmentFormController::class);

        //-------------------------------Satisfaction Assessment Settings-------------------------------------------
        Route::get('satisfaction-assessment-settings', [SatisfactionAssessmentSettingsController::class, 'index'])->name('satisfaction-assessment-settings.index');
        Route::get('satisfaction-assessment-settings/create', [SatisfactionAssessmentSettingsController::class, 'create'])->name('satisfaction-assessment-settings.create');
        Route::post('satisfaction-assessment-settings', [SatisfactionAssessmentSettingsController::class, 'store'])->name('satisfaction-assessment-settings.store');
        Route::get('satisfaction-assessment-settings/{id}', [SatisfactionAssessmentSettingsController::class, 'show'])->name('satisfaction-assessment-settings.show');
        Route::get('satisfaction-assessment-settings/{id}/edit', [SatisfactionAssessmentSettingsController::class, 'edit'])->name('satisfaction-assessment-settings.edit');
        Route::put('satisfaction-assessment-settings/{id}', [SatisfactionAssessmentSettingsController::class, 'update'])->name('satisfaction-assessment-settings.update');
        Route::delete('satisfaction-assessment-settings/{id}', [SatisfactionAssessmentSettingsController::class, 'destroy'])->name('satisfaction-assessment-settings.destroy');

        //-------------------------------Performance Assessment-------------------------------------------
        Route::get('performance-assessment/{id}/print', [PerformanceAssessmentController::class, 'print'])->name('performance-assessment.print');
        Route::resource('performance-assessment', PerformanceAssessmentController::class);

        //-------------------------------Duty Time-------------------------------------------
        Route::resource('duty-time', DutyTimeController::class);

        //-------------------------------Day off (วันหยุดรายคน)-------------------------------------------
        Route::get('day-off', [DayOffController::class, 'index'])->name('day-off.index');
        Route::get('day-off/import/template', [DayOffController::class, 'importTemplate'])->name('day-off.import.template');
        Route::post('day-off/import', [DayOffController::class, 'import'])->name('day-off.import');
        Route::get('day-off/{user}/entries/create', [DayOffController::class, 'create'])->whereNumber('user')->name('day-off.entry.create');
        Route::post('day-off/{user}/entries', [DayOffController::class, 'store'])->whereNumber('user')->name('day-off.entry.store');
        Route::get('day-off/{user}/entries/{entry}/edit', [DayOffController::class, 'edit'])->whereNumber('user')->name('day-off.entry.edit');
        Route::put('day-off/{user}/entries/{entry}', [DayOffController::class, 'update'])->whereNumber('user')->name('day-off.entry.update');
        Route::delete('day-off/{user}/entries/{entry}', [DayOffController::class, 'destroy'])->whereNumber('user')->name('day-off.entry.destroy');
        Route::get('day-off/{user}', [DayOffController::class, 'userShow'])->whereNumber('user')->name('day-off.user.show');

        //-------------------------------Scheduling-------------------------------------------
        Route::get('scheduling/import/template', [SchedulingController::class, 'importTemplate'])->name('scheduling.import.template');
        Route::post('scheduling/import', [SchedulingController::class, 'import'])->name('scheduling.import');
        Route::post('scheduling/bulk-destroy', [SchedulingController::class, 'bulkDestroy'])->name('scheduling.bulk-destroy');
        Route::post('scheduling/{id}/insert', [SchedulingController::class, 'insertStore'])->name('scheduling.insert');
        Route::resource('scheduling', SchedulingController::class);
        Route::post('get-client-location', [SchedulingController::class, 'clientLocation'])->name('client.location');
        Route::get('schedulings/today', [SchedulingController::class, 'todayScheduling'])->name('today.scheduling');

        //-------------------------------Client user assignment (under Scheduling menu)-------------------------------------------
        Route::get('assignment-attendance-tracking', [UserAssignmentAttendanceTrackingController::class, 'index'])->name('assignment-attendance-tracking.index');
        Route::post('client-user-assignment/{id}/insert', [ClientUserAssignmentController::class, 'insertStore'])->name('client-user-assignment.insert');
        Route::resource('client-user-assignment', ClientUserAssignmentController::class);

        //-------------------------------User time attendance-------------------------------------------
        Route::get('user-time-attendance/export-excel', [UserTimeAttendanceController::class, 'exportExcel'])->name('user-time-attendance.export-excel');
        Route::resource('user-time-attendance', UserTimeAttendanceController::class);

        //-------------------------------Leave-------------------------------------------
        Route::get('leave-export-excel', [LeaveController::class, 'exportExcel'])->name('leave.export-excel');
        Route::get('leave/{id}/print', [LeaveController::class, 'print'])->name('leave.print');
        Route::post('leave/{id}/signatures', [LeaveController::class, 'saveSignatures'])->name('leave.signatures');
        Route::match(['get','post'],'hr/my-slip', [\App\Http\Controllers\HrSlipController::class, 'preview'])->name('hr.slip');
        Route::prefix('hr')->name('hr.')->controller(\App\Http\Controllers\HrOperationsController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('records', 'store')->name('store');
            Route::post('rates', 'rates')->name('rates');
            Route::post('records/{id}', 'advance')->name('advance');
            Route::get('records/{id}/print', 'document')->name('print');
            Route::post('payroll/{id}/holiday', 'holiday')->name('holiday');
        });
        Route::post('leave-limits', [\App\Http\Controllers\LeaveRoutingController::class, 'limits'])->name('leave.limits');
        Route::get('leave-routing', [\App\Http\Controllers\LeaveRoutingController::class, 'index'])->name('leave.routing');
        Route::post('leave-routing', [\App\Http\Controllers\LeaveRoutingController::class, 'store'])->name('leave.routing.store');
        Route::post('leave-routing/bulk', [\App\Http\Controllers\LeaveRoutingController::class, 'storeMany'])->name('leave.routing.bulk');
        Route::post('leave/{id}/decision', [\App\Http\Controllers\LeaveRoutingController::class, 'decide'])->name('leave.decide');
        Route::resource('leave', LeaveController::class);
        Route::get('leaves/guard-details/{guardId}', [LeaveController::class, 'getGuardDetails'])->name('leave.guard-details');
        Route::get('leaves/today', [LeaveController::class, 'todayLeave'])->name('today.leave');
        Route::get('leave-available-replacement-guards', [LeaveController::class, 'getAvailableReplacementGuardsForLeave'])->name('leave.available-replacement-guards');
        Route::post('leave-replace-for-leave', [LeaveController::class, 'replaceForLeave'])->name('leave.replace-for-leave');

        //-------------------------------Expense-------------------------------------------
        Route::get('expense/excel-export', [ExpenseController::class, 'exportExcel'])->name('expense.excel-export');
        Route::resource('expense', ExpenseController::class);

        //-------------------------------Stock-------------------------------------------
        Route::get('stock-control', [StockControlController::class, 'index'])->name('stock-control.index');
        Route::get('stock-control/export-excel', [StockControlController::class, 'exportExcel'])->name('stock-control.export-excel');
        Route::get('stock-reports/aging', [\App\Http\Controllers\StockAgingReportController::class, 'index'])->name('stock-reports.aging');
        Route::get('stock-reports/aging/export', [\App\Http\Controllers\StockAgingReportController::class, 'export'])->name('stock-reports.aging.export');
        Route::get('stock/barcodes/print', [\App\Http\Controllers\StockBarcodeController::class, 'printLabels'])->name('stock.barcodes.print');
        Route::get('stock-scan', [\App\Http\Controllers\StockBarcodeController::class, 'scanPage'])->name('stock.scan');
        Route::get('stock-scan/lookup', [\App\Http\Controllers\StockBarcodeController::class, 'lookup'])->name('stock.scan.lookup');
        Route::post('stock-scan/action', [\App\Http\Controllers\StockBarcodeController::class, 'scanAction'])->name('stock.scan.action');
        Route::post('uniform-return/{id}/settle', [\App\Http\Controllers\UniformReturnController::class, 'settle'])->name('uniform-return.settle');
        Route::get('uniform-return/request', [\App\Http\Controllers\UniformReturnController::class, 'requestForm'])->name('uniform-return.request');
        Route::post('uniform-return/request', [\App\Http\Controllers\UniformReturnController::class, 'submitRequest'])->name('uniform-return.request-submit');
        Route::resource('uniform-return', \App\Http\Controllers\UniformReturnController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('stock-count/export-history', [\App\Http\Controllers\StockCountController::class, 'exportHistory'])->name('stock-count.export-history');
        Route::get('stock-count/{id}/count', [\App\Http\Controllers\StockCountController::class, 'countForm'])->name('stock-count.count-form');
        Route::post('stock-count/{id}/count', [\App\Http\Controllers\StockCountController::class, 'count'])->name('stock-count.count');
        Route::post('stock-count/{id}/verify', [\App\Http\Controllers\StockCountController::class, 'verify'])->name('stock-count.verify');
        Route::post('stock-count/{id}/reject', [\App\Http\Controllers\StockCountController::class, 'reject'])->name('stock-count.reject');
        Route::post('stock-count/{id}/accounting', [\App\Http\Controllers\StockCountController::class, 'recordAccounting'])->name('stock-count.accounting');
        Route::post('stock-count/{id}/cancel', [\App\Http\Controllers\StockCountController::class, 'cancel'])->name('stock-count.cancel');
        Route::post('stock-count/{id}/verify-step2', [\App\Http\Controllers\WarehouseE2eController::class, 'verifyStockCountStep2'])->name('stock-count.verify-step2');
        Route::post('stock-count/{id}/explain-variance', [\App\Http\Controllers\WarehouseE2eController::class, 'explainStockCountVariance'])->name('stock-count.explain-variance');
        Route::post('stock-count/{id}/approve-adjustment', [\App\Http\Controllers\WarehouseE2eController::class, 'approveStockCountAdjustment'])->name('stock-count.approve-adjustment');
        Route::post('stock-count/{id}/recount', [\App\Http\Controllers\WarehouseE2eController::class, 'requestStockCountRecount'])->name('stock-count.recount');
        Route::post('stock-count/{id}/hold-adjustment', [\App\Http\Controllers\WarehouseE2eController::class, 'holdStockCountAdjustment'])->name('stock-count.hold-adjustment');
        Route::post('stock-count/{id}/resume-hold', [\App\Http\Controllers\WarehouseE2eController::class, 'resumeStockCountFromHold'])->name('stock-count.resume-hold');
        // Warehouse Wave 4 & Wave 6 E2E Flow Routes (Flow 01-04)
        Route::post('stock-requisition/{id}/staff-approve', [\App\Http\Controllers\WarehouseE2eController::class, 'staffApproveRequisition'])->name('stock-requisition.staff-approve');
        Route::post('stock-requisition/{id}/head-approve', [\App\Http\Controllers\WarehouseE2eController::class, 'headApproveRequisition'])->name('stock-requisition.head-approve');
        Route::post('stock-requisition/{id}/executive-approve', [\App\Http\Controllers\WarehouseE2eController::class, 'executiveApproveRequisition'])->name('stock-requisition.executive-approve');
        Route::post('stock-requisition/{id}/confirm-receipt', [\App\Http\Controllers\WarehouseE2eController::class, 'confirmReceiptRequisition'])->name('stock-requisition.confirm-receipt');
        Route::post('stock-requisition/{id}/confirm-payroll', [\App\Http\Controllers\WarehouseE2eController::class, 'confirmPayrollDeduction'])->name('stock-requisition.confirm-payroll');
        Route::post('stock-requisition/{id}/confirm-cash-payment', [\App\Http\Controllers\WarehouseE2eController::class, 'confirmCashPayment'])->name('stock-requisition.confirm-cash-payment');
        Route::post('stock-requisition/{id}/settle-remaining-cash', [\App\Http\Controllers\WarehouseE2eController::class, 'settleRemainingCash'])->name('stock-requisition.settle-remaining-cash');
        Route::post('stock-requisition/{id}/hr-review', [\App\Http\Controllers\WarehouseE2eController::class, 'hrReviewRequisition'])->name('stock-requisition.hr-review');
        Route::post('stock-requisition/{id}/reject', [\App\Http\Controllers\WarehouseE2eController::class, 'rejectRequisition'])->name('stock-requisition.reject');
        Route::post('stock-requisition/{id}/disburse-partial', [\App\Http\Controllers\WarehouseE2eController::class, 'disburseRequisition'])->name('stock-requisition.disburse-partial');
        Route::post('stock-requisition/{id}/report-discrepancy', [\App\Http\Controllers\WarehouseE2eController::class, 'reportDiscrepancy'])->name('stock-requisition.report-discrepancy');
        Route::post('stock-requisition/{id}/check-discrepancy', [\App\Http\Controllers\WarehouseE2eController::class, 'checkDiscrepancy'])->name('stock-requisition.check-discrepancy');
        Route::post('stock-requisition/{id}/resolve-discrepancy', [\App\Http\Controllers\WarehouseE2eController::class, 'resolveDiscrepancy'])->name('stock-requisition.resolve-discrepancy');
        Route::post('stock-requisition/{id}/shortage-pr', [\App\Http\Controllers\WarehouseE2eController::class, 'createShortagePr'])->name('stock-requisition.shortage-pr');
        Route::post('purchase-request/{id}/revise', [\App\Http\Controllers\WarehouseE2eController::class, 'revisePurchaseRequest'])->name('purchase-request.revise');
        Route::post('purchase-request/{id}/cancel', [\App\Http\Controllers\WarehouseE2eController::class, 'cancelPurchaseRequest'])->name('purchase-request.cancel');
        Route::post('purchase-order/{id}/revise', [\App\Http\Controllers\WarehouseE2eController::class, 'revisePurchaseOrder'])->name('purchase-order.revise');
        Route::post('purchase-order/{id}/cancel', [\App\Http\Controllers\WarehouseE2eController::class, 'cancelPurchaseOrder'])->name('purchase-order.cancel');
        Route::post('purchase-order/{id}/head-approve', [\App\Http\Controllers\WarehouseE2eController::class, 'headApprovePurchaseOrder'])->name('purchase-order.head-approve');
        Route::post('purchase-order/{id}/executive-approve', [\App\Http\Controllers\WarehouseE2eController::class, 'executiveApprovePurchaseOrder'])->name('purchase-order.executive-approve');
        Route::get('uniform-return/employee-history/{guardUserId}', [\App\Http\Controllers\WarehouseE2eController::class, 'employeeUniformHistory'])->name('uniform-return.employee-history');
        Route::post('uniform-return/submit-buyback', [\App\Http\Controllers\WarehouseE2eController::class, 'submitBuyback'])->name('uniform-return.submit-buyback');
        Route::post('uniform-return/{id}/employee-agreement', [\App\Http\Controllers\WarehouseE2eController::class, 'employeeAgreementBuyback'])->name('uniform-return.employee-agreement');
        Route::post('uniform-return/{id}/send-back', [\App\Http\Controllers\WarehouseE2eController::class, 'sendBackBuyback'])->name('uniform-return.send-back');
        Route::post('uniform-return/{id}/resubmit', [\App\Http\Controllers\WarehouseE2eController::class, 'resubmitBuyback'])->name('uniform-return.resubmit');
        Route::post('uniform-return/{id}/warehouse-intake', [\App\Http\Controllers\WarehouseE2eController::class, 'warehouseIntakeBuyback'])->name('uniform-return.warehouse-intake');
        Route::post('uniform-return/{id}/warehouse-discrepancy', [\App\Http\Controllers\WarehouseE2eController::class, 'warehouseIntakeDiscrepancyBuyback'])->name('uniform-return.warehouse-discrepancy');
        Route::post('uniform-return/{id}/finance-payout', [\App\Http\Controllers\WarehouseE2eController::class, 'financePayoutBuyback'])->name('uniform-return.finance-payout');
        Route::post('uniform-return/{id}/payout-correction', [\App\Http\Controllers\WarehouseE2eController::class, 'recordBuybackPayoutCorrection'])->name('uniform-return.payout-correction');
        Route::post('uniform-return/{id}/approve-buyback', [\App\Http\Controllers\WarehouseE2eController::class, 'approveBuyback'])->name('uniform-return.approve-buyback');
        Route::post('uniform-return/{id}/reject-buyback', [\App\Http\Controllers\WarehouseE2eController::class, 'rejectBuyback'])->name('uniform-return.reject-buyback');
        Route::post('uniform-return/{id}/return-item', [\App\Http\Controllers\WarehouseE2eController::class, 'returnItemBuyback'])->name('uniform-return.return-item');
        Route::post('uniform-return/{id}/acknowledge-return', [\App\Http\Controllers\WarehouseE2eController::class, 'acknowledgeReturnBuyback'])->name('uniform-return.acknowledge-return');
        Route::post('unit-asset-register/{id}/transfer-request', [\App\Http\Controllers\WarehouseE2eController::class, 'createAssetTransferRequest'])->name('unit-asset-register.transfer-request');
        Route::post('asset-transfer/{id}/handover', [\App\Http\Controllers\WarehouseE2eController::class, 'handOverAssetTransfer'])->name('asset-transfer.handover');
        Route::post('asset-transfer/{id}/verify-receive', [\App\Http\Controllers\WarehouseE2eController::class, 'receiveAssetTransfer'])->name('asset-transfer.verify-receive');
        Route::post('asset-transfer/{id}/resolve-exception', [\App\Http\Controllers\WarehouseE2eController::class, 'resolveAssetTransferException'])->name('asset-transfer.resolve-exception');
        Route::resource('stock-count', \App\Http\Controllers\StockCountController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('vendors/{vendor}/item-price/{stockItem}', [\App\Http\Controllers\VendorController::class, 'itemPrice'])->name('vendor.item-price');
        Route::get('vendor/price-comparison', [\App\Http\Controllers\VendorController::class, 'priceComparisonPage'])->name('vendor.price-comparison');
        Route::get('vendor/price-comparison/{stockItem}/data', [\App\Http\Controllers\VendorController::class, 'priceComparisonData'])->name('vendor.price-comparison.data');
        Route::post('vendor/item-prices', [\App\Http\Controllers\VendorController::class, 'storeItemPrice'])->name('vendor.item-price.store');
        Route::delete('vendor/item-prices/{vendorItemPrice}', [\App\Http\Controllers\VendorController::class, 'destroyItemPrice'])->name('vendor.item-price.destroy');
        Route::resource('vendor', \App\Http\Controllers\VendorController::class);
        Route::post('stock/quick-store', [StockController::class, 'quickStore'])->name('stock.quick-store');
        Route::resource('stock', StockController::class);
        Route::post('stock-category/quick-store', [\App\Http\Controllers\StockCategoryController::class, 'quickStore'])->name('stock-category.quick-store');
        Route::resource('stock-category', \App\Http\Controllers\StockCategoryController::class);
        Route::get('warehouse/dashboard', [\App\Http\Controllers\WarehouseDashboardController::class, 'index'])->name('warehouse.dashboard');
        Route::post('warehouse/dashboard/check-low-stock', [\App\Http\Controllers\WarehouseDashboardController::class, 'checkLowStock'])->name('warehouse.dashboard.check-low-stock');
        Route::post('warehouse/dashboard/low-stock/create-pr-batch', [\App\Http\Controllers\WarehouseDashboardController::class, 'createPrFromAlertsBatch'])->name('warehouse.dashboard.low-stock.create-pr-batch');
        Route::post('warehouse/dashboard/low-stock/{id}/create-pr', [\App\Http\Controllers\WarehouseDashboardController::class, 'createPrFromAlert'])->name('warehouse.dashboard.low-stock.create-pr');
        Route::post('warehouse/dashboard/low-stock/{id}/mark-reviewed', [\App\Http\Controllers\WarehouseDashboardController::class, 'markAlertReviewed'])->name('warehouse.dashboard.low-stock.mark-reviewed');
        Route::resource('warehouse', \App\Http\Controllers\WarehouseController::class);
        Route::get('stock-movement', [\App\Http\Controllers\StockMovementController::class, 'index'])->name('stock-movement.index');
        Route::get('stock-movement/create', [\App\Http\Controllers\StockMovementController::class, 'create'])->name('stock-movement.create');
        Route::post('stock-movement', [\App\Http\Controllers\StockMovementController::class, 'store'])->name('stock-movement.store');
        Route::get('stock-movement/{movement}', [\App\Http\Controllers\StockMovementController::class, 'show'])->whereNumber('movement')->name('stock-movement.show');
        Route::get('stock-movement/{movement}/edit', [\App\Http\Controllers\StockMovementController::class, 'edit'])->whereNumber('movement')->name('stock-movement.edit');
        Route::put('stock-movement/{movement}', [\App\Http\Controllers\StockMovementController::class, 'update'])->whereNumber('movement')->name('stock-movement.update');
        Route::delete('stock-movement/{movement}', [\App\Http\Controllers\StockMovementController::class, 'destroy'])->whereNumber('movement')->name('stock-movement.destroy');

        Route::get('stock-requisition/import/template', [\App\Http\Controllers\StockRequisitionController::class, 'importTemplate'])->name('stock-requisition.import.template');
        Route::post('stock-requisition/import', [\App\Http\Controllers\StockRequisitionController::class, 'importFromExcel'])->name('stock-requisition.import');
        Route::get('stock-requisition/deduction-preview', [\App\Http\Controllers\WarehouseE2eController::class, 'deductionPreview'])->name('stock-requisition.deduction-preview');
        Route::get('stock-requisition/contract/{contractId}/equipment-summary', [\App\Http\Controllers\StockRequisitionController::class, 'contractEquipmentSummary'])->whereNumber('contractId')->name('stock-requisition.contract-equipment-summary');
        Route::get('stock-requisition/new-site-check', [\App\Http\Controllers\StockRequisitionController::class, 'newSiteCheck'])->name('stock-requisition.new-site-check');
        Route::post('stock-requisition/create-shortage-pr', [\App\Http\Controllers\StockRequisitionController::class, 'createShortagePr'])->name('stock-requisition.create-shortage-pr');
        Route::post('stock-requisition/{id}/submit', [\App\Http\Controllers\StockRequisitionController::class, 'submit'])->name('stock-requisition.submit');
        Route::get('stock-requisition/{id}/print', [\App\Http\Controllers\StockRequisitionController::class, 'print'])->name('stock-requisition.print');
        Route::get('stock-requisition/{id}/delivery-note', [\App\Http\Controllers\StockRequisitionController::class, 'deliveryNote'])->name('stock-requisition.delivery-note');
        Route::post('stock-requisition/{id}/signatures', [\App\Http\Controllers\StockRequisitionController::class, 'saveSignatures'])->name('stock-requisition.signatures');
        Route::post('stock-requisition/{id}/upload-received', [\App\Http\Controllers\StockRequisitionController::class, 'uploadReceived'])->name('stock-requisition.upload-received');
        Route::post('stock-requisition/{id}/disburse', [\App\Http\Controllers\StockRequisitionController::class, 'disburse'])->name('stock-requisition.disburse');
        Route::post('stock-requisition/{id}/receive', [\App\Http\Controllers\StockRequisitionController::class, 'receive'])->name('stock-requisition.receive');
        Route::patch('stock-requisition/{id}/payroll-deduction', [\App\Http\Controllers\StockRequisitionController::class, 'updatePayrollDeduction'])->name('stock-requisition.payroll-deduction');
        Route::resource('stock-requisition', \App\Http\Controllers\StockRequisitionController::class);

        Route::post('purchase-request/{id}/submit', [\App\Http\Controllers\PurchaseRequestController::class, 'submit'])->name('purchase-request.submit');
        Route::post('purchase-request/{id}/signatures', [\App\Http\Controllers\PurchaseRequestController::class, 'saveSignatures'])->name('purchase-request.signatures');
        Route::post('purchase-request/{id}/reject', [\App\Http\Controllers\PurchaseRequestController::class, 'reject'])->name('purchase-request.reject');
        Route::get('purchase-request/{id}/print', [\App\Http\Controllers\PurchaseRequestController::class, 'print'])->name('purchase-request.print');
        Route::resource('purchase-request', \App\Http\Controllers\PurchaseRequestController::class);

        Route::get('purchase-order/create-from-pr', [\App\Http\Controllers\PurchaseOrderController::class, 'createFromPr'])->name('purchase-order.create-from-pr');
        Route::get('purchase-order/compare-prices/{stockItem}', [\App\Http\Controllers\VendorController::class, 'comparePrices'])->name('purchase-order.compare-prices');
        Route::post('purchase-order/{id}/approve-emergency', [\App\Http\Controllers\PurchaseOrderController::class, 'approveEmergency'])->name('purchase-order.approve-emergency');
        Route::post('purchase-order/{id}/confirm-received', [\App\Http\Controllers\PurchaseOrderController::class, 'confirmReceived'])->name('purchase-order.confirm-received');
        Route::post('purchase-order/{id}/close-partial', [\App\Http\Controllers\PurchaseOrderController::class, 'closePartial'])->name('purchase-order.close-partial');
        Route::post('purchase-order/close-request/{closeRequestId}/approve', [\App\Http\Controllers\PurchaseOrderController::class, 'approveCloseRequest'])->name('purchase-order.close-request.approve');
        Route::post('purchase-order/close-request/{closeRequestId}/reject', [\App\Http\Controllers\PurchaseOrderController::class, 'rejectCloseRequest'])->name('purchase-order.close-request.reject');
        Route::post('purchase-order/close-request/{closeRequestId}/cancel', [\App\Http\Controllers\PurchaseOrderController::class, 'cancelCloseRequest'])->name('purchase-order.close-request.cancel');
        Route::post('purchase-order/{id}/send-to-vendor', [\App\Http\Controllers\PurchaseOrderController::class, 'sendToVendor'])->name('purchase-order.send-to-vendor');
        Route::post('purchase-order/{id}/submit', [\App\Http\Controllers\PurchaseOrderController::class, 'submit'])->name('purchase-order.submit');
        Route::post('purchase-order/{id}/signatures', [\App\Http\Controllers\PurchaseOrderController::class, 'saveSignatures'])->name('purchase-order.signatures');
        Route::post('purchase-order/{id}/reject', [\App\Http\Controllers\PurchaseOrderController::class, 'reject'])->name('purchase-order.reject');
        Route::get('purchase-order/{id}/print', [\App\Http\Controllers\PurchaseOrderController::class, 'print'])->name('purchase-order.print');
        Route::resource('purchase-order', \App\Http\Controllers\PurchaseOrderController::class);

        Route::get('equipment-purchase-report/export-excel', [EquipmentPurchaseReportController::class, 'exportExcel'])->name('equipment-purchase-report.export-excel');

        Route::get('goods-receipt/create-from-po', [\App\Http\Controllers\GoodsReceiptController::class, 'createFromPo'])->name('goods-receipt.create-from-po');
        Route::post('goods-receipt/{id}/confirm', [\App\Http\Controllers\GoodsReceiptController::class, 'confirm'])->name('goods-receipt.confirm');
        Route::post('goods-receipt/{id}/3way-match', [\App\Http\Controllers\WarehouseE2eController::class, 'verifyThreeWayMatch'])->name('goods-receipt.3way-match');
        Route::post('goods-receipt/{id}/3way-send-to-vendor', [\App\Http\Controllers\WarehouseE2eController::class, 'sendThreeWayInvoiceToVendor'])->name('goods-receipt.3way-send-to-vendor');
        Route::post('goods-receipt/{id}/3way-resubmit', [\App\Http\Controllers\WarehouseE2eController::class, 'resubmitThreeWayInvoice'])->name('goods-receipt.3way-resubmit');
        Route::post('goods-receipt/{id}/record-ap', [\App\Http\Controllers\WarehouseE2eController::class, 'recordAp'])->name('goods-receipt.record-ap');
        Route::post('goods-receipt/{id}/confirm-payment', [\App\Http\Controllers\WarehouseE2eController::class, 'confirmPayment'])->name('goods-receipt.confirm-payment');
        Route::post('goods-receipt/{id}/vendor-replacement', [\App\Http\Controllers\WarehouseE2eController::class, 'vendorReplacementGoodsReceipt'])->name('goods-receipt.vendor-replacement');
        Route::get('goods-receipt/{id}/print', [\App\Http\Controllers\GoodsReceiptController::class, 'print'])->name('goods-receipt.print');
        Route::resource('goods-receipt', \App\Http\Controllers\GoodsReceiptController::class);

        Route::get('asset-inspection/stock-items-by-affiliation', [\App\Http\Controllers\AssetInspectionController::class, 'getStockItemsByAffiliation'])->name('asset-inspection.stock-items');
        Route::post('asset-inspection/{id}/complete', [\App\Http\Controllers\AssetInspectionController::class, 'complete'])->name('asset-inspection.complete');
        Route::get('asset-inspection/{id}/print', [\App\Http\Controllers\AssetInspectionController::class, 'print'])->name('asset-inspection.print');
        Route::resource('asset-inspection', \App\Http\Controllers\AssetInspectionController::class);

        Route::get('employer-meeting-report/{id}/print', [\App\Http\Controllers\EmployerMeetingReportController::class, 'print'])->name('employer-meeting-report.print');
        Route::resource('employer-meeting-report', \App\Http\Controllers\EmployerMeetingReportController::class);

        Route::get('employment-confirmation/{employment_confirmation}/print', [EmploymentConfirmationController::class, 'print'])->name('employment-confirmation.print');
        Route::resource('employment-confirmation', EmploymentConfirmationController::class)->parameters([
            'employment-confirmation' => 'employment_confirmation',
        ]);

        Route::get('asset-handover/{asset_handover}/print', [AssetHandoverController::class, 'print'])->name('asset-handover.print');
        Route::resource('asset-handover', AssetHandoverController::class)->parameters([
            'asset-handover' => 'asset_handover',
        ]);

        Route::resource('audit-checklist-question', AuditChecklistQuestionController::class)->parameters([
            'audit-checklist-question' => 'audit_checklist_question',
        ]);
        Route::get('audit-checklist/{audit_checklist}/print', [AuditChecklistController::class, 'print'])->name('audit-checklist.print');
        Route::resource('audit-checklist', AuditChecklistController::class)->parameters([
            'audit-checklist' => 'audit_checklist',
        ]);

        Route::get('objective-report/{objective_report}/print', [ObjectiveReportController::class, 'print'])->name('objective-report.print');
        Route::resource('objective-report', ObjectiveReportController::class)->parameters([
            'objective-report' => 'objective_report',
        ]);

        Route::get('document-request/{document_request}/print', [DocumentRequestController::class, 'print'])->name('document-request.print');
        Route::resource('document-request', DocumentRequestController::class)->parameters([
            'document-request' => 'document_request',
        ]);

        Route::get('purchase-tax/{purchase_tax_report}/print', [PurchaseTaxReportController::class, 'print'])->name('purchase-tax.print');
        Route::post('purchase-tax/{purchase_tax_report}/import-from-goods-receipts', [PurchaseTaxReportController::class, 'importFromGoodsReceipts'])->name('purchase-tax.import-from-goods-receipts');
        Route::resource('purchase-tax', PurchaseTaxReportController::class)->parameters([
            'purchase-tax' => 'purchase_tax_report',
        ]);

        Route::get('guard-inspection-report/{id}/print', [\App\Http\Controllers\GuardInspectionReportController::class, 'print'])->name('guard-inspection-report.print');
        Route::get('guard-inspection-report/prefill-rows', [\App\Http\Controllers\GuardInspectionReportController::class, 'prefillRows'])->name('guard-inspection-report.prefill-rows');
        Route::resource('guard-inspection-report', \App\Http\Controllers\GuardInspectionReportController::class);

        Route::get('safect-stock/{id}/print', [\App\Http\Controllers\SafectStockReportController::class, 'print'])->name('safect-stock.print');
        Route::get('safect-stock/prefill-rows', [\App\Http\Controllers\SafectStockReportController::class, 'prefillRows'])->name('safect-stock.prefill-rows');
        Route::get('safect-stock/prefill-stock-levels', [\App\Http\Controllers\SafectStockReportController::class, 'prefillStockLevels'])->name('safect-stock.prefill-stock-levels');
        Route::resource('safect-stock', \App\Http\Controllers\SafectStockReportController::class);

        Route::get('patrol-operation-plan/{id}/print', [\App\Http\Controllers\PatrolOperationPlanController::class, 'print'])->name('patrol-operation-plan.print');
        Route::resource('patrol-operation-plan', \App\Http\Controllers\PatrolOperationPlanController::class);

        Route::get('patrol-operation-record/prefill-grid', [\App\Http\Controllers\PatrolOperationRecordController::class, 'prefillGrid'])->name('patrol-operation-record.prefill-grid');
        Route::get('patrol-operation-record/{id}/print', [\App\Http\Controllers\PatrolOperationRecordController::class, 'print'])->name('patrol-operation-record.print');
        Route::resource('patrol-operation-record', \App\Http\Controllers\PatrolOperationRecordController::class);

        Route::get('asset-incident-report/{id}/print', [\App\Http\Controllers\AssetIncidentReportController::class, 'print'])->name('asset-incident-report.print');
        Route::resource('asset-incident-report', \App\Http\Controllers\AssetIncidentReportController::class);

        Route::get('daily-incident-report/{id}/print', [\App\Http\Controllers\DailyIncidentReportController::class, 'print'])->name('daily-incident-report.print');
        Route::get('daily-incident-report/guard-details/{guardId}', [\App\Http\Controllers\DailyIncidentReportController::class, 'guardDetails'])->name('daily-incident-report.guard-details');
        Route::get('daily-incident-report/incident-entries', [\App\Http\Controllers\DailyIncidentReportController::class, 'incidentEntries'])->name('daily-incident-report.incident-entries');
        Route::resource('daily-incident-report', \App\Http\Controllers\DailyIncidentReportController::class);

        //-------------------------------Employee working summary (สรุปแรงทำงานพนักงาน — ดึงรายงานอย่างเดียว)-------------------------------------------
        Route::get('summary-of-working/report', [\App\Http\Controllers\EmployeeWorkingSummaryController::class, 'report'])->name('summary-of-working.report');
        Route::get('summary-of-working/report/export-excel', [\App\Http\Controllers\EmployeeWorkingSummaryController::class, 'exportExcel'])->name('summary-of-working.report-export-excel');

        //-------------------------------Document registration (ทะเบียนรายชื่อเอกสาร)-------------------------------------------
        Route::get('document-registration/print', [\App\Http\Controllers\DocumentRegistrationController::class, 'printRegister'])->name('document-registration.print');
        Route::resource('document-registration', \App\Http\Controllers\DocumentRegistrationController::class)->parameters(['document-registration' => 'document_registration']);

        //-------------------------------ทะเบียนรายการความเสี่ยง (Risk assessment register ISO)-------------------------------------------
        Route::get('risk-assessment-register/{risk_assessment_register}/print', [\App\Http\Controllers\RiskAssessmentRegisterController::class, 'print'])->name('risk-assessment-register.print');
        Route::resource('risk-assessment-register', \App\Http\Controllers\RiskAssessmentRegisterController::class)->parameters(['risk-assessment-register' => 'risk_assessment_register']);

        //-------------------------------ใบประเมินผลการทดลองงานของพนักงาน-------------------------------------------
        Route::get('employee-performance-form/{employee_performance_form}/print', [\App\Http\Controllers\EmployeePerformanceFormController::class, 'print'])->name('employee-performance-form.print');
        Route::resource('employee-performance-form', \App\Http\Controllers\EmployeePerformanceFormController::class)->parameters(['employee-performance-form' => 'employee_performance_form']);

        //-------------------------------แผนการพัฒนาบุคลากร (Personnel development plan)-------------------------------------------
        Route::get('personnel-development-plan/{personnel_development_plan}/print', [\App\Http\Controllers\PersonnelDevelopmentPlanController::class, 'print'])->name('personnel-development-plan.print');
        Route::resource('personnel-development-plan', \App\Http\Controllers\PersonnelDevelopmentPlanController::class)->parameters(['personnel-development-plan' => 'personnel_development_plan']);

        //-------------------------------แบบประเมินความพึงพอใจของลูกค้า (Customer satisfaction assessment form — 7 ข้อ คะแนน 1–4)-------------------------------------------
        Route::get('customer-satisfaction-form/{customer_satisfaction_form}/print', [\App\Http\Controllers\CustomerSatisfactionFormController::class, 'print'])->name('customer-satisfaction-form.print');
        Route::resource('customer-satisfaction-form', \App\Http\Controllers\CustomerSatisfactionFormController::class)->parameters(['customer-satisfaction-form' => 'customer_satisfaction_form']);

        //-------------------------------ข้อมูลเบื้องต้นในการสำรวจสถานที่ (Site survey info)-------------------------------------------
        Route::get('site-survey-info/{site_survey_info}/print', [\App\Http\Controllers\SiteSurveyInfoController::class, 'print'])->name('site-survey-info.print');
        Route::resource('site-survey-info', \App\Http\Controllers\SiteSurveyInfoController::class)->parameters(['site-survey-info' => 'site_survey_info']);

        //-------------------------------ขอตรวจสอบประวัติอาชญากรรม (Criminal record check request / personnel verification)-------------------------------------------
        Route::get('personnel-verification/{personnel_verification}/print', [\App\Http\Controllers\PersonnelVerificationController::class, 'print'])->name('personnel-verification.print');
        Route::resource('personnel-verification', \App\Http\Controllers\PersonnelVerificationController::class)->parameters([
            'personnel-verification' => 'personnel_verification',
        ]);

        //-------------------------------หนังสือเตือน / หนังสือกล่าวโทษ (Disciplinary action)-------------------------------------------
        Route::get('disciplinary-action/{disciplinary_action}/print', [\App\Http\Controllers\DisciplinaryActionController::class, 'print'])->name('disciplinary-action.print');
        Route::resource('disciplinary-action', \App\Http\Controllers\DisciplinaryActionController::class)->parameters([
            'disciplinary-action' => 'disciplinary_action',
        ]);

        //-------------------------------ทะเบียนรายการวัตถุประสงค์ (Register of purpose / KPIs)-------------------------------------------
        Route::get('register-of-purpose/print', [\App\Http\Controllers\RegisterOfPurposeController::class, 'printRegister'])->name('register-of-purpose.print');
        Route::resource('register-of-purpose', \App\Http\Controllers\RegisterOfPurposeController::class)->parameters(['register-of-purpose' => 'register_of_purpose']);

        //-------------------------------ทะเบียนใบคำขอปฏิบัติการแก้ไข (Corrective Action Request log)-------------------------------------------
        Route::get('register-of-application-forms/print', [\App\Http\Controllers\CorrectiveActionRequestLogController::class, 'printRegister'])->name('register-of-application-forms.print');
        Route::resource('register-of-application-forms', \App\Http\Controllers\CorrectiveActionRequestLogController::class)->parameters([
            'register-of-application-forms' => 'corrective_action_request_log',
        ]);

        //-------------------------------ใบคำขอปฏิบัติการแก้ไข CAR (แบบฟอร์มเอกสาร — แยกจากทะเบียน CAR)-------------------------------------------
        Route::get('corrective-action-request/{corrective_action_request}/print', [\App\Http\Controllers\CorrectiveActionRequestController::class, 'print'])->name('corrective-action-request.print');
        Route::resource('corrective-action-request', \App\Http\Controllers\CorrectiveActionRequestController::class)->parameters([
            'corrective-action-request' => 'corrective_action_request',
        ]);

        //-------------------------------บันทึกรับข้อมูลย้อนกลับ (Feedback record)-------------------------------------------
        Route::get('feedback-record/{feedback_record}/print', [\App\Http\Controllers\FeedbackRecordController::class, 'print'])->name('feedback-record.print');
        Route::resource('feedback-record', \App\Http\Controllers\FeedbackRecordController::class)->parameters([
            'feedback-record' => 'feedback_record',
        ]);

        //-------------------------------แผนการบริหารงาน (ACTION PLAN)-------------------------------------------
        Route::get('management-plan/{management_plan}/print', [\App\Http\Controllers\ManagementPlanController::class, 'print'])->name('management-plan.print');
        Route::resource('management-plan', \App\Http\Controllers\ManagementPlanController::class)->parameters([
            'management-plan' => 'management_plan',
        ]);

        //-------------------------------รายชื่อผู้เข้าร่วมกิจกรรม (List of event participants)-------------------------------------------
        Route::get('list-of-event-participants/{event_participant_list}/print', [\App\Http\Controllers\EventParticipantListController::class, 'print'])->name('list-of-event-participants.print');
        Route::resource('list-of-event-participants', \App\Http\Controllers\EventParticipantListController::class)->parameters([
            'list-of-event-participants' => 'event_participant_list',
        ]);

        //-------------------------------รายชื่อผู้ตรวจติดตามภายใน (Internal auditor list)-------------------------------------------
        Route::get('list-of-internal-auditors/{internal_auditor_list}/print', [\App\Http\Controllers\InternalAuditorListController::class, 'print'])->name('list-of-internal-auditors.print');
        Route::resource('list-of-internal-auditors', \App\Http\Controllers\InternalAuditorListController::class)->parameters([
            'list-of-internal-auditors' => 'internal_auditor_list',
        ]);

        //-------------------------------กำหนดการตรวจติดตามภายใน (Internal audit schedule)-------------------------------------------
        Route::get('internal-audit-schedule/{internal_audit_schedule}/print', [\App\Http\Controllers\InternalAuditScheduleController::class, 'print'])->name('internal-audit-schedule.print');
        Route::resource('internal-audit-schedule', \App\Http\Controllers\InternalAuditScheduleController::class)->parameters([
            'internal-audit-schedule' => 'internal_audit_schedule',
        ]);

        //-------------------------------แผนการตรวจติดตามภายใน (Internal audit plan)-------------------------------------------
        Route::get('internal-audit-plan/{internal_audit_plan}/print', [\App\Http\Controllers\InternalAuditPlanController::class, 'print'])->name('internal-audit-plan.print');
        Route::resource('internal-audit-plan', \App\Http\Controllers\InternalAuditPlanController::class)->parameters([
            'internal-audit-plan' => 'internal_audit_plan',
        ]);

        //-------------------------------ข้อมูลลูกค้าเบื้องต้น (Basic customer information survey)-------------------------------------------
        Route::get('customer-information/{customer_information}/print', [\App\Http\Controllers\CustomerInformationController::class, 'print'])->name('customer-information.print');
        Route::resource('customer-information', \App\Http\Controllers\CustomerInformationController::class)->parameters([
            'customer-information' => 'customer_information',
        ]);

        //-------------------------------สมุดควบคุมทรัพย์สินหน่วยงาน (Unit asset register)-------------------------------------------
        Route::get('unit-asset-register/site-report', [\App\Http\Controllers\UnitAssetRegisterController::class, 'siteReport'])->name('unit-asset-register.site-report');
        Route::get('unit-asset-register/{unit_asset_register}/transfer', [\App\Http\Controllers\UnitAssetRegisterController::class, 'transferForm'])->name('unit-asset-register.transfer-form');
        Route::post('unit-asset-register/{unit_asset_register}/transfer', [\App\Http\Controllers\UnitAssetRegisterController::class, 'transfer'])->name('unit-asset-register.transfer');
        Route::get('unit-asset-register/{unit_asset_register}/print', [\App\Http\Controllers\UnitAssetRegisterController::class, 'print'])->name('unit-asset-register.print');
        Route::resource('unit-asset-register', \App\Http\Controllers\UnitAssetRegisterController::class)->parameters([
            'unit-asset-register' => 'unit_asset_register',
        ]);

        //-------------------------------ทะเบียนรายชื่อพนักงานประจำ (Permanent employee register)-------------------------------------------
        Route::get('register-of-employee/print', [\App\Http\Controllers\PermanentEmployeeRegisterController::class, 'printRegister'])->name('register-of-employee.print');
        Route::get('register-of-employee/print/export-excel', [\App\Http\Controllers\PermanentEmployeeRegisterController::class, 'exportPrintExcel'])->name('register-of-employee.print.export-excel');
        Route::post('register-of-employee/prefill', [\App\Http\Controllers\PermanentEmployeeRegisterController::class, 'prefill'])->name('register-of-employee.prefill');
        Route::get('register-of-employee/{permanent_employee_register}/export-excel', [\App\Http\Controllers\PermanentEmployeeRegisterController::class, 'exportExcel'])->name('register-of-employee.export-excel');
        Route::resource('register-of-employee', \App\Http\Controllers\PermanentEmployeeRegisterController::class)->parameters(['register-of-employee' => 'permanent_employee_register']);

        //-------------------------------ทะเบียนรายการความรู้ (Knowledge register)-------------------------------------------
        Route::get('register-of-knowledge/{knowledge_register}/print', [\App\Http\Controllers\KnowledgeRegisterController::class, 'print'])->name('register-of-knowledge.print');
        Route::resource('register-of-knowledge', \App\Http\Controllers\KnowledgeRegisterController::class)->parameters(['register-of-knowledge' => 'knowledge_register']);

        //-------------------------------แบบบันทึกรายงานเหตุการณ์ผิดปกติ-------------------------------------------
        Route::get('abnormal-incident/{abnormal_incident}/print', [\App\Http\Controllers\AbnormalIncidentReportController::class, 'print'])->name('abnormal-incident.print');
        Route::resource('abnormal-incident', \App\Http\Controllers\AbnormalIncidentReportController::class)->parameters(['abnormal-incident' => 'abnormal_incident']);

        //-------------------------------ใบแจ้งขออัตรากำลังคน (Personnel request)-------------------------------------------
        Route::get('personnel-request/{personnel_request}/print', [\App\Http\Controllers\PersonnelRequestController::class, 'print'])->name('personnel-request.print');
        Route::resource('personnel-request', \App\Http\Controllers\PersonnelRequestController::class)->parameters(['personnel-request' => 'personnel_request']);

        //-------------------------------Calibration history (รายการประวัติการสอบเทียบ)-------------------------------------------
        Route::get('calibration-history/{calibration_history}/print', [CalibrationHistoryController::class, 'print'])->name('calibration-history.print');
        Route::resource('calibration-history', CalibrationHistoryController::class)->parameters(['calibration-history' => 'calibration_history']);

        //-------------------------------Job Description (ใบกำหนดหน้าที่งาน)-------------------------------------------
        Route::get('job-description/{jobDescription}/print', [\App\Http\Controllers\JobDescriptionController::class, 'print'])->name('job-description.print');
        Route::resource('job-description', \App\Http\Controllers\JobDescriptionController::class)->parameters(['job-description' => 'jobDescription']);

        //-------------------------------Resignation form (ใบลาออก)-------------------------------------------
        Route::get('resignation-form/export-excel', [\App\Http\Controllers\ResignationFormController::class, 'exportExcel'])
            ->name('resignation-form.export-excel');
        Route::get('resignation-form/lookup-employee/{userId}', [\App\Http\Controllers\ResignationFormController::class, 'lookupEmployee'])
            ->whereNumber('userId')
            ->name('resignation-form.lookup-employee');
        Route::post('resignation-form/{id}/signatures', [\App\Http\Controllers\ResignationFormController::class, 'saveSignatures'])->name('resignation-form.signatures');
        Route::get('resignation-form/{id}/print', [\App\Http\Controllers\ResignationFormController::class, 'print'])->name('resignation-form.print');
        Route::get('resignation-form/{id}/print-wage-slip', [\App\Http\Controllers\ResignationFormController::class, 'printWageAppointmentSlip'])->name('resignation-form.print-wage-slip');
        Route::get('resignation-form/{id}/wage-slip/edit', [\App\Http\Controllers\ResignationFormController::class, 'editWageSlip'])->name('resignation-form.edit-wage-slip');
        Route::put('resignation-form/{id}/wage-slip', [\App\Http\Controllers\ResignationFormController::class, 'updateWageSlip'])->name('resignation-form.update-wage-slip');
        Route::resource('resignation-form', \App\Http\Controllers\ResignationFormController::class);

        //-------------------------------Referral form (ใบส่งตัวพนักงาน)-------------------------------------------
        Route::get('referral-form/lookup-employee/{userId}', [\App\Http\Controllers\ReferralFormController::class, 'lookupEmployee'])
            ->whereNumber('userId')
            ->name('referral-form.lookup-employee');
        Route::get('referral-form/lookup-contact-user/{userId}', [\App\Http\Controllers\ReferralFormController::class, 'lookupContactUser'])
            ->whereNumber('userId')
            ->name('referral-form.lookup-contact-user');
        Route::get('referral-form/{referral_form}/print-letter', [\App\Http\Controllers\ReferralFormController::class, 'printLetter'])->name('referral-form.print-letter');
        Route::get('referral-form/{referral_form}/print-permission-request', [\App\Http\Controllers\ReferralFormController::class, 'printPermissionRequest'])->name('referral-form.print-permission-request');
        Route::get('referral-form/{referral_form}/print-roster', [\App\Http\Controllers\ReferralFormController::class, 'printRoster'])->name('referral-form.print-roster');
        Route::resource('referral-form', \App\Http\Controllers\ReferralFormController::class);

        //-------------------------------ขออนุมัติอบรมภายนอก (External training request)-------------------------------------------
        Route::get('external-training-request/{external_training_request}/print', [\App\Http\Controllers\ExternalTrainingRequestController::class, 'print'])
            ->name('external-training-request.print');
        Route::resource('external-training-request', \App\Http\Controllers\ExternalTrainingRequestController::class);

        //-------------------------------ใบขออนุญาตใช้รถส่วนกลาง (Central vehicle request)-------------------------------------------
        Route::get('central-vehicle-request/{central_vehicle_request}/print', [\App\Http\Controllers\CentralVehicleRequestController::class, 'print'])
            ->name('central-vehicle-request.print');
        Route::resource('central-vehicle-request', \App\Http\Controllers\CentralVehicleRequestController::class);

        //-------------------------------แบบฟอร์มคัดเลือกผู้ให้บริการจากภายนอกรายใหม่ (Vendor selection)-------------------------------------------
        Route::get('vendor-selection/report/avl', [\App\Http\Controllers\VendorSelectionController::class, 'reportAvl'])
            ->name('vendor-selection.report-avl');
        Route::get('vendor-selection/{vendor_selection}/print', [\App\Http\Controllers\VendorSelectionController::class, 'print'])
            ->name('vendor-selection.print');
        Route::resource('vendor-selection', \App\Http\Controllers\VendorSelectionController::class)->parameters([
            'vendor-selection' => 'vendor_selection',
        ]);

        //-------------------------------บันทึกการประเมินผู้ขาย/ผู้รับจ้าง (Vendor evaluation record)-------------------------------------------
        Route::get('vendor-evaluation-record/{vendor_evaluation_record}/print', [VendorEvaluationRecordController::class, 'print'])
            ->name('vendor-evaluation-record.print');
        Route::resource('vendor-evaluation-record', VendorEvaluationRecordController::class)->parameters([
            'vendor-evaluation-record' => 'vendor_evaluation_record',
        ]);

        Route::get('security-employment-contract/{id}/print', [SecurityEmploymentContractController::class, 'print'])->name('security-employment-contract.print');
        Route::get('security-employment-contract-employer-locations', [SecurityEmploymentContractController::class, 'employerLocations'])->name('security-employment-contract.employer-locations');
        Route::resource('security-employment-contract', SecurityEmploymentContractController::class)->parameters(['security_employment_contract' => 'id']);

        //-------------------------------Check-in (เช็คยอดร่วมแถว)-------------------------------------------
        Route::get('check-in', [\App\Http\Controllers\CheckInController::class, 'index'])->name('check-in.index');
        Route::post('check-in', [\App\Http\Controllers\CheckInController::class, 'store'])->name('check-in.store');
        Route::get('check-in/records', [\App\Http\Controllers\CheckInController::class, 'records'])->name('check-in.records');
        Route::get('check-in/tracking', [\App\Http\Controllers\CheckInController::class, 'tracking'])->name('check-in.tracking');
        Route::delete('check-in/records/{id}', [\App\Http\Controllers\CheckInController::class, 'destroyRecord'])->name('check-in.records.destroy');
        Route::get('check-in-location/export', [\App\Http\Controllers\CheckInLocationController::class, 'export'])->name('check-in-location.export');
        Route::get('check-in-location/import/template', [\App\Http\Controllers\CheckInLocationController::class, 'importTemplate'])->name('check-in-location.import.template');
        Route::post('check-in-location/import', [\App\Http\Controllers\CheckInLocationController::class, 'import'])->name('check-in-location.import');
        Route::resource('check-in-location', \App\Http\Controllers\CheckInLocationController::class);

        //-------------------------------Attendance-------------------------------------------
        Route::get('attendance/export-excel', [AttendanceController::class, 'exportExcel'])->name('attendance.export-excel');
        Route::resource('attendance', AttendanceController::class);
        Route::get('attendance-missing-checkin/export-excel', [AttendanceController::class, 'exportMissingCheckInExcel'])->name('attendance.missing-checkin.export-excel');
        Route::get('attendance-missing-checkin', [AttendanceController::class, 'missingCheckIn'])->name('attendance.missing-checkin');
        Route::get('attendance-late-absent-report/export-excel', [AttendanceController::class, 'exportLateAbsentReportExcel'])->name('attendance.late-absent-report.export-excel');
        Route::get('attendance-late-absent-report', [AttendanceController::class, 'lateAbsentReport'])->name('attendance.late-absent-report');
        Route::get('attendance-available-replacement-guards', [AttendanceController::class, 'getAvailableReplacementGuards'])->name('attendance.available-replacement-guards');
        Route::post('attendance-replace-absent-guard', [AttendanceController::class, 'replaceAbsentGuard'])->name('attendance.replace-absent-guard');
        Route::get('attendance-report', [AttendanceController::class, 'report'])->name('attendance.report');
        Route::post('attendance-report/upload-signed', [AttendanceController::class, 'uploadReportSigned'])->name('attendance.report.upload-signed');
        Route::post('attendance/upload-signed', [AttendanceController::class, 'uploadSignedFromIndex'])->name('attendance.upload-signed');
        Route::get('punch', [AttendanceController::class, 'punch'])->name('punch');

        //-------------------------------Spot Check-------------------------------------------
        Route::get('spot-check', [SpotCheckReportController::class, 'index'])->name('spot-check.index');
        Route::get('spot-check/site-day', [SpotCheckReportController::class, 'siteDayDetail'])->name('spot-check.site-day');
        Route::get('spot-check/export', [SpotCheckReportController::class, 'export'])->name('spot-check.export');
        Route::post('spot-check/import', [SpotCheckReportController::class, 'import'])->name('spot-check.import');
        Route::get('spot-check/show', [SpotCheckReportController::class, 'show'])->name('spot-check.show');
        Route::put('spot-check/{id}', [SpotCheckReportController::class, 'update'])->name('spot-check.update');
        Route::delete('spot-check/{id}', [SpotCheckReportController::class, 'destroy'])->name('spot-check.destroy');

        //-------------------------------Patrol work (งานสายตรวจ)-------------------------------------------
        Route::get('patrol-work/assignments', [PatrolWorkAssignmentController::class, 'index'])->name('patrol-work.assignments.index');
        Route::get('patrol-work/assignments/create', [PatrolWorkAssignmentController::class, 'create'])->name('patrol-work.assignments.create');
        Route::post('patrol-work/assignments', [PatrolWorkAssignmentController::class, 'store'])->name('patrol-work.assignments.store');
        Route::get('patrol-work/assignments/{id}/edit', [PatrolWorkAssignmentController::class, 'edit'])->name('patrol-work.assignments.edit');
        Route::put('patrol-work/assignments/{id}', [PatrolWorkAssignmentController::class, 'update'])->name('patrol-work.assignments.update');
        Route::delete('patrol-work/assignments/{id}', [PatrolWorkAssignmentController::class, 'destroy'])->name('patrol-work.assignments.destroy');
        Route::post('patrol-work/mobile-site-policy', [PatrolWorkController::class, 'updateMobileSitePolicy'])->name('patrol-work.mobile-site-policy');
        Route::get('patrol-work/export-excel', [PatrolWorkController::class, 'exportExcel'])->name('patrol-work.export-excel');
        Route::get('patrol-work', [PatrolWorkController::class, 'index'])->name('patrol-work.index');
        Route::get('patrol-work/create', [PatrolWorkController::class, 'create'])->name('patrol-work.create');
        Route::post('patrol-work', [PatrolWorkController::class, 'store'])->name('patrol-work.store');
        Route::get('patrol-work/{id}/edit', [PatrolWorkController::class, 'edit'])->name('patrol-work.edit');
        Route::put('patrol-work/{id}', [PatrolWorkController::class, 'update'])->name('patrol-work.update');
        Route::get('patrol-work/day/{userId}/{date}', [PatrolWorkController::class, 'showDay'])
            ->name('patrol-work.day.show')
            ->where(['userId' => '[0-9]+', 'date' => '[0-9]{4}-[0-9]{2}-[0-9]{2}']);
        Route::get('patrol-user-history', [\App\Http\Controllers\PatrolUserHistoryController::class, 'index'])->name('patrol-user-history.index');
        Route::get('patrol-user-history/{userId}/profile-modal', [\App\Http\Controllers\PatrolUserHistoryController::class, 'profileModal'])
            ->name('patrol-user-history.profile-modal')
            ->whereNumber('userId');
        Route::put('patrol-user-history/{userId}/profile', [\App\Http\Controllers\PatrolUserHistoryController::class, 'updateProfile'])
            ->name('patrol-user-history.update-profile')
            ->whereNumber('userId');
        Route::get('patrol-user-history/{userId}/attachment/{filename}', [\App\Http\Controllers\PatrolUserHistoryController::class, 'showAttachment'])
            ->name('patrol-user-history.attachment')
            ->whereNumber('userId')
            ->where('filename', '[^/]+');
        Route::get('patrol-user-history/{userId}', [\App\Http\Controllers\PatrolUserHistoryController::class, 'show'])
            ->name('patrol-user-history.show')
            ->whereNumber('userId');
        Route::get('patrol-work/{id}', [PatrolWorkController::class, 'show'])->name('patrol-work.show');
        Route::delete('patrol-work/{id}', [PatrolWorkController::class, 'destroy'])->name('patrol-work.destroy');

        //-------------------------------Contract-------------------------------------------
        Route::get('contract/list/client', [ContractController::class, 'indexClient'])->name('contract.client.index');
        Route::get('contract/list/staff', [ContractController::class, 'indexStaff'])->name('contract.staff.index');
        Route::resource('contract', ContractController::class);
        Route::resource('contract-settings', ContractSettingsController::class);
        Route::post('contract-settings/{id}/set-default', [ContractSettingsController::class, 'setDefault'])->name('contract-settings.set-default');
        Route::get('contract-user/employee-signature-preview', [ContractUserController::class, 'employeeSignaturePreview'])
            ->name('contract-user.employee-signature-preview');
        Route::resource('contract-user', ContractUserController::class);

        //-------------------------------complainant-------------------------------------------
        Route::resource('complainant', ComplainantController::class);

        //-------------------------------complainant-------------------------------------------
        Route::resource('complainant-attachment', ComplainantattAchmentController::class);

        //-------------------------------Payroll-------------------------------------------
        Route::get('user-payroll', [UserPayrollController::class, 'index'])->name('user-payroll.index');
        Route::post('user-payroll', [UserPayrollController::class, 'store'])->name('user-payroll.store');
        Route::get('user-payroll/{id}/edit', [UserPayrollController::class, 'edit'])->name('user-payroll.edit');
        Route::put('user-payroll/{id}', [UserPayrollController::class, 'update'])->name('user-payroll.update');
        Route::delete('user-payroll/{id}', [UserPayrollController::class, 'destroy'])->name('user-payroll.destroy');
        Route::get('user-payroll/{id}', [UserPayrollController::class, 'show'])->name('user-payroll.show');
        Route::get('payroll/export-excel', [PayRollController::class, 'exportExcel'])->name('payroll.export-excel');
        Route::post('payroll/bulk-destroy', [PayRollController::class, 'bulkDestroy'])->name('payroll.bulk-destroy');
        Route::get('payroll-monthly-summary', [PayrollMonthlySummaryController::class, 'index'])->name('payroll-monthly-summary.index');
        Route::get('payroll-monthly-summary/export-excel', [PayrollMonthlySummaryController::class, 'exportExcel'])->name('payroll-monthly-summary.export-excel');
        Route::get('payroll-monthly-summary/{guard}/{salaryMonth}', [PayrollMonthlySummaryController::class, 'show'])
            ->where('salaryMonth', '\d{4}-\d{2}')
            ->name('payroll-monthly-summary.show');
        Route::resource('payroll', PayRollController::class);

        //-------------------------------Payroll Report (เอกสาร Payroll)-------------------------------------------
        Route::get('payroll-report/documents', [PayrollReportController::class, 'documents'])->name('payroll-report.documents');

        //-------------------------------Withdraw Money (เบิกเงิน)-------------------------------------------
        Route::get('withdraw-money/allowed-dates', [WithdrawMoneyController::class, 'allowedWithdrawDates'])->name('withdraw-money.allowed-dates');
        Route::get('withdraw-money/export-excel', [WithdrawMoneyController::class, 'exportExcel'])->name('withdraw-money.export-excel');
        Route::get('withdraw-money/report/export-excel', [WithdrawMoneyController::class, 'exportReportExcel'])->name('withdraw-money.report.export-excel');
        Route::get('withdraw-money/report', [WithdrawMoneyController::class, 'report'])->name('withdraw-money.report');
        Route::get('withdraw-money/report/signatures', [WithdrawMoneyController::class, 'reportSignatures'])->name('withdraw-money.report.signatures');
        Route::post('withdraw-money/report/create-record', [WithdrawMoneyController::class, 'createReportRecord'])->name('withdraw-money.report.create-record');
        Route::post('withdraw-money/report/upload-signed', [WithdrawMoneyController::class, 'uploadReportSigned'])->name('withdraw-money.report.upload-signed');
        Route::patch('withdraw-money/{id}/status', [WithdrawMoneyController::class, 'updateStatus'])->name('withdraw-money.update-status');
        Route::post('withdraw-money/bulk-update-status', [WithdrawMoneyController::class, 'bulkUpdateStatus'])->name('withdraw-money.bulk-update-status');
        Route::resource('withdraw-money', WithdrawMoneyController::class);

        //-------------------------------Reserve Money (เบิกเงินสำรองจ่าย)-------------------------------------------
        Route::get('reserve-money', [ReserveMoneyController::class, 'index'])->name('reserve-money.index');
        Route::get('reserve-money/export-excel', [ReserveMoneyController::class, 'exportExcel'])->name('reserve-money.export-excel');
        Route::get('reserve-money/create-general', [ReserveMoneyController::class, 'createGeneral'])->name('reserve-money.create-general');
        Route::get('reserve-money/create-fuel', [ReserveMoneyController::class, 'createFuel'])->name('reserve-money.create-fuel');
        Route::post('reserve-money', [ReserveMoneyController::class, 'store'])->name('reserve-money.store');
        Route::post('reserve-money/{id}/approve', [ReserveMoneyController::class, 'approve'])->name('reserve-money.approve');
        Route::post('reserve-money/{id}/reject', [ReserveMoneyController::class, 'reject'])->name('reserve-money.reject');
        Route::post('reserve-money-bulk-approve', [ReserveMoneyController::class, 'bulkApprove'])->name('reserve-money.bulk-approve');
        Route::get('reserve-money/{id}/print', [ReserveMoneyController::class, 'print'])->name('reserve-money.print');
        Route::get('reserve-money/{id}', [ReserveMoneyController::class, 'show'])->name('reserve-money.show');
        Route::get('reserve-money/{id}/edit', [ReserveMoneyController::class, 'edit'])->name('reserve-money.edit');
        Route::put('reserve-money/{id}', [ReserveMoneyController::class, 'update'])->name('reserve-money.update');
        Route::delete('reserve-money/{id}', [ReserveMoneyController::class, 'destroy'])->name('reserve-money.destroy');

        //-------------------------------Payroll-------------------------------------------
        Route::resource('invoice', InvoiceController::class);
        Route::get('invoice-new/{id}/print', [InvoiceNewController::class, 'print'])->name('invoice-new.print');
        Route::get('invoice-new/{id}/pdf', [InvoiceNewController::class, 'pdf'])->name('invoice-new.pdf');
        Route::post('invoice-new/{invoice_new}/signatures', [InvoiceNewController::class, 'saveSignatures'])->name('invoice-new.signatures');
        Route::get('invoice-new/{invoice_new}/complete', [InvoiceNewController::class, 'completeForm'])->name('invoice-new.complete-form');
        Route::post('invoice-new/{invoice_new}/complete', [InvoiceNewController::class, 'complete'])->name('invoice-new.complete');
        Route::put('invoice-new/{invoice_new}/approve', [InvoiceNewController::class, 'approve'])->name('invoice-new.approve');
        Route::post('invoice-new-bulk-approve', [InvoiceNewController::class, 'bulkApprove'])->name('invoice-new.bulk-approve');
        if (file_exists(__DIR__ . '/marketing_batch3_accounting.php')) {
            require __DIR__ . '/marketing_batch3_accounting.php';
        }
        Route::resource('invoice-new', InvoiceNewController::class);
        Route::get('invoice-new-client-details', [InvoiceNewController::class, 'clientDetails'])->name('invoice-new.client-details');
        Route::get('invoice-new-main-site-locations', [InvoiceNewController::class, 'mainSiteLocations'])->name('invoice-new.main-site-locations');
        Route::get('invoice-new-contract-items', [InvoiceNewController::class, 'contractItems'])->name('invoice-new.contract-items');
        Route::get('invoice-new-copy-from-search', [InvoiceNewController::class, 'copyFromSearch'])->name('invoice-new.copy-from-search');
        Route::get('invoice-new-copy-from-data', [InvoiceNewController::class, 'copyFromData'])->name('invoice-new.copy-from-data');

        Route::get('receipt-report', [ReceiptReportController::class, 'index'])->name('receipt-report.index');
        Route::get('receipt-report/export-excel', [ReceiptReportController::class, 'exportExcel'])->name('receipt-report.export-excel');
        Route::patch('receipt-report/receipts/{receipt}/fee', [ReceiptReportController::class, 'updateFee'])->name('receipt-report.update-fee');
        Route::patch('receipt-report/receipts/{receipt}/actual-received-amount', [ReceiptReportController::class, 'updateActualReceivedAmount'])->name('receipt-report.update-actual-received-amount');
        Route::patch('receipt-report/receipts/{receipt}/follow-up-status', [ReceiptReportController::class, 'updateFollowUpStatus'])->name('receipt-report.update-follow-up-status');
        Route::patch('receipt-report/receipts/{receipt}/transfer-date', [ReceiptReportController::class, 'updateTransferDate'])->name('receipt-report.update-transfer-date');
        Route::get('profit-loss', [ProfitLossController::class, 'index'])->name('profit-loss.index');
        Route::get('profit-loss/export-excel', [ProfitLossController::class, 'exportExcel'])->name('profit-loss.export-excel');
        Route::get('profit-loss/print', [ProfitLossController::class, 'print'])->name('profit-loss.print');
        Route::get('receipt/{id}/print', [ReceiptController::class, 'print'])->name('receipt.print');
        Route::get('receipt/{id}/pdf', [ReceiptController::class, 'pdf'])->name('receipt.pdf');
        Route::post('receipt/{encrypted_receipt}/signatures', [ReceiptController::class, 'saveSignatures'])->name('receipt.signatures');
        Route::get('receipt/{receipt}/complete', [ReceiptController::class, 'completeForm'])->name('receipt.complete-form');
        Route::post('receipt/{receipt}/complete', [ReceiptController::class, 'complete'])->name('receipt.complete');
        Route::put('receipt/{receipt}/approve', [ReceiptController::class, 'approve'])->name('receipt.approve');
        Route::post('receipt-bulk-approve', [ReceiptController::class, 'bulkApprove'])->name('receipt.bulk-approve');
        Route::resource('receipt', ReceiptController::class);
        Route::get('receipt-client-details', [ReceiptController::class, 'clientDetails'])->name('receipt.client-details');
        Route::get('receipt-invoice-details', [ReceiptController::class, 'invoiceDetails'])->name('receipt.invoice-details');
        Route::get('receipt-main-site-locations', [ReceiptController::class, 'mainSiteLocations'])->name('receipt.main-site-locations');

        //-------------------------------Credit note / Tax invoice (ใบลดหนี้ / ใบกำกับภาษี)-------------------------------------------
        Route::get('credit-note-tax-invoice/{id}/print', [CreditNoteTaxInvoiceController::class, 'print'])->name('credit-note-tax-invoice.print');
        Route::get('credit-note-tax-invoice/{credit_note_tax_invoice}/complete', [CreditNoteTaxInvoiceController::class, 'completeForm'])->name('credit-note-tax-invoice.complete-form');
        Route::post('credit-note-tax-invoice/{credit_note_tax_invoice}/complete', [CreditNoteTaxInvoiceController::class, 'complete'])->name('credit-note-tax-invoice.complete');
        Route::post('credit-note-tax-invoice/{credit_note_tax_invoice}/signatures', [CreditNoteTaxInvoiceController::class, 'saveSignatures'])->name('credit-note-tax-invoice.signatures');
        Route::put('credit-note-tax-invoice/{credit_note_tax_invoice}/approve', [CreditNoteTaxInvoiceController::class, 'approve'])->name('credit-note-tax-invoice.approve');
        Route::get('credit-note-tax-invoice-receipt-details', [CreditNoteTaxInvoiceController::class, 'receiptDetails'])->name('credit-note-tax-invoice.receipt-details');
        Route::get('credit-note-tax-invoice-invoice-details', [CreditNoteTaxInvoiceController::class, 'invoiceDetails'])->name('credit-note-tax-invoice.invoice-details');
        Route::get('credit-note-tax-invoice-main-sites', [CreditNoteTaxInvoiceController::class, 'mainSiteLocations'])->name('credit-note-tax-invoice.main-site-locations');
        Route::get('credit-note-tax-invoice-client-details', [CreditNoteTaxInvoiceController::class, 'clientDetails'])->name('credit-note-tax-invoice.client-details');
        Route::resource('credit-note-tax-invoice', CreditNoteTaxInvoiceController::class);

        Route::get('client-site', [InvoiceController::class, 'clientSite'])->name('client.site');
        Route::get('invoice/{id}/payment/create', [InvoiceController::class, 'invoicePaymentCreate'])->name('invoice.payment.create');
        Route::post('invoice/{id}/payment/store', [InvoiceController::class, 'invoicePaymentStore'])->name('invoice.payment.store');
        Route::delete('invoice/{id}/payment/{pid}/destroy', [InvoiceController::class, 'invoicePaymentDestroy'])->name('invoice.payment.destroy');

        // Invocie Payment
        Route::post('invoice/{id}/banktransfer/payment', [InvoiceController::class, 'banktransferPayment'])->name('invoice.banktransfer.payment');
        Route::get('invoice-payment-status/{id}/{status}', [InvoiceController::class, 'invoicePaymentStatus'])->name('invoice.bank.transfer.action');
        Route::post('invoice/{id}/stripe/payment', [InvoiceController::class, 'InvoiceStripePayment'])->name('invoice.stripe.payment');
        Route::post('invoice/{id}/paypal', [InvoiceController::class, 'invoicePaypal'])->name('invoice.paypal');
        Route::get('invoice/{id}/paypal/{status}', [InvoiceController::class, 'invoicePaypalStatus'])->name('invoice.paypal.status');
        Route::get('invoice/flutterwave/{id}/{tx_ref}', [InvoiceController::class, 'invoiceFlutterwave'])->name('invoice.flutterwave');
        Route::post('invoice/{id}/paystack/payment', [InvoiceController::class, 'invoicePaystack'])->name('invoice.paystack.payment');
        Route::get('/invoice/paystack/{pay_id}/{i_id}', [InvoiceController::class, 'invoicePaystackStatus'])->name('invoice.paystack');

        //-------------------------------ใบเสนอราคา (Quotation)-------------------------------------------
        Route::get('quotation', [QuotationController::class, 'index'])->name('quotation.index');
        Route::get('quotation/create', [QuotationController::class, 'create'])->name('quotation.create');
        Route::post('quotation', [QuotationController::class, 'store'])->name('quotation.store');
        Route::post('quotation/{id}/signatures', [QuotationController::class, 'saveSignatures'])->name('quotation.signatures');
        Route::get('quotation/{id}', [QuotationController::class, 'show'])->name('quotation.show');
        Route::get('quotation/{id}/document', [QuotationController::class, 'document'])->name('quotation.document');
        Route::get('quotation/{id}/pdf', [QuotationController::class, 'pdf'])->name('quotation.pdf');
        Route::get('quotation/{id}/image/{filename}/delete', [QuotationController::class, 'deleteImage'])->name('quotation.image.delete');
        Route::get('quotation/{id}/signed-document/delete', [QuotationController::class, 'deleteSignedDocument'])->name('quotation.signed-document.delete');
        Route::get('quotation/{id}/signed-document', [QuotationController::class, 'downloadSignedDocument'])->middleware('signed')->name('quotation.signed-document.download');
        Route::get('quotation/{id}/edit', [QuotationController::class, 'edit'])->name('quotation.edit');
        Route::put('quotation/{id}', [QuotationController::class, 'update'])->name('quotation.update');
        Route::delete('quotation/{id}', [QuotationController::class, 'destroy'])->name('quotation.destroy');

        //-------------------------------Accept The Debt (หนังสือยอมรับสภาพหนี้)-------------------------------------------
        Route::get('accept-the-debt/guard-details/{guardId}', [\App\Http\Controllers\AcceptTheDebtController::class, 'guardDetails'])->name('accept-the-debt.guard-details');
        Route::get('accept-the-debt/{id}/print', [\App\Http\Controllers\AcceptTheDebtController::class, 'print'])->name('accept-the-debt.print');
        Route::resource('accept-the-debt', \App\Http\Controllers\AcceptTheDebtController::class);

        //-------------------------------Third Party Record (บันทึกบุคคลภายนอก)-------------------------------------------
        Route::get('third-party-record/print-blank', [\App\Http\Controllers\ThirdPartyRecordController::class, 'printBlank'])->name('third-party-record.print-blank');
        Route::post('third-party-record/store-with-attachment', [\App\Http\Controllers\ThirdPartyRecordController::class, 'storeWithAttachment'])->name('third-party-record.store-with-attachment');
        Route::get('third-party-record/{id}/print', [\App\Http\Controllers\ThirdPartyRecordController::class, 'print'])->name('third-party-record.print');
        Route::post('third-party-record/{id}/upload-signed', [\App\Http\Controllers\ThirdPartyRecordController::class, 'uploadSigned'])->name('third-party-record.upload-signed');
        Route::resource('third-party-record', \App\Http\Controllers\ThirdPartyRecordController::class);

        //-------------------------------ภงด.3-------------------------------------------
        Route::get('pnd3', [\App\Http\Controllers\Pnd3Controller::class, 'index'])->name('pnd3.index');
        Route::get('pnd3/preview', [\App\Http\Controllers\Pnd3Controller::class, 'preview'])->name('pnd3.preview');
        Route::get('pnd3/export', [\App\Http\Controllers\Pnd3Controller::class, 'export'])->name('pnd3.export');
        Route::post('pnd3/upload-signed', [\App\Http\Controllers\Pnd3Controller::class, 'uploadSigned'])->name('pnd3.upload-signed');
        Route::delete('pnd3/{id}', [\App\Http\Controllers\Pnd3Controller::class, 'destroy'])->name('pnd3.destroy');

        //-------------------------------ประกันสังคม-------------------------------------------
        Route::get('social-security', [\App\Http\Controllers\SocialSecurityController::class, 'index'])->name('social-security.index');
        Route::get('social-security/export', [\App\Http\Controllers\SocialSecurityController::class, 'export'])->name('social-security.export');

        //-------------------------------Satisfaction Assessment (แบบประเมินความพึงพอใจ - เอกสาร)-------------------------------------------
        Route::get('satisfaction-assessment', [SatisfactionAssessmentController::class, 'index'])->name('satisfaction-assessment.index');
        Route::get('satisfaction-assessment/create', [SatisfactionAssessmentController::class, 'create'])->name('satisfaction-assessment.create');
        Route::post('satisfaction-assessment', [SatisfactionAssessmentController::class, 'store'])->name('satisfaction-assessment.store');
        Route::get('satisfaction-assessment/{id}/print', [SatisfactionAssessmentController::class, 'print'])->name('satisfaction-assessment.print');
        Route::post('satisfaction-assessment/{id}/signatures', [SatisfactionAssessmentController::class, 'saveSignatures'])->name('satisfaction-assessment.signatures');
        Route::get('satisfaction-assessment/{id}', [SatisfactionAssessmentController::class, 'show'])->name('satisfaction-assessment.show');
        Route::get('satisfaction-assessment/{id}/edit', [SatisfactionAssessmentController::class, 'edit'])->name('satisfaction-assessment.edit');
        Route::put('satisfaction-assessment/{id}', [SatisfactionAssessmentController::class, 'update'])->name('satisfaction-assessment.update');
        Route::delete('satisfaction-assessment/{id}', [SatisfactionAssessmentController::class, 'destroy'])->name('satisfaction-assessment.destroy');

        //-------------------------------Measure Risk Level (แบบฟอร์มการวัดระดับความเสี่ยง)-------------------------------------------
        Route::get('measure-risk-leve/print-blank', [\App\Http\Controllers\MeasureRiskLevelController::class, 'printBlank'])->name('measure-risk-leve.print-blank');
        Route::post('measure-risk-leve/store-with-attachment', [\App\Http\Controllers\MeasureRiskLevelController::class, 'storeWithAttachment'])->name('measure-risk-leve.store-with-attachment');
        Route::get('measure-risk-leve/{id}/print', [\App\Http\Controllers\MeasureRiskLevelController::class, 'print'])->name('measure-risk-leve.print');
        Route::post('measure-risk-leve/{id}/signatures', [\App\Http\Controllers\MeasureRiskLevelController::class, 'saveSignatures'])->name('measure-risk-leve.signatures');
        Route::resource('measure-risk-leve', \App\Http\Controllers\MeasureRiskLevelController::class);

        //-------------------------------Job Application-------------------------------------------
        Route::get('thai-address-data', ThaiAddressDataController::class)->name('thai-address.data');
        Route::post('rehire/check', [\App\Http\Controllers\RehireReviewController::class, 'check'])->name('rehire.check');
        Route::post('rehire/{id}', [\App\Http\Controllers\RehireReviewController::class, 'record'])->name('rehire.record');
        Route::resource('job-application', JobApplicationController::class);
        Route::post('job-application/{id}/signatures', [JobApplicationController::class, 'saveSignatures'])->name('job-application.signatures');
        Route::get('job-application/{id}/document', [JobApplicationController::class, 'document'])->name('job-application.document');
        Route::put('job-application/{id}/approve', [JobApplicationController::class, 'approve'])->name('job-application.approve');
        Route::put('job-application/{id}/reject', [JobApplicationController::class, 'reject'])->name('job-application.reject');

        //-------------------------------ลูกค้าขอใบเสนอราคา (เว็บไซต์)-------------------------------------------
        Route::get('website-quote-request/export-excel', [WebsiteQuoteRequestController::class, 'exportExcel'])->name('website-quote-request.export-excel');
        Route::resource('website-quote-request', WebsiteQuoteRequestController::class);

        //-------------------------------Marketing Workflow Modules-------------------------------------------
        foreach (['marketing_wave0.php', 'marketing_client.php', 'marketing_templates.php', 'marketing_pipeline.php', 'marketing_dashboard.php', 'marketing_handoff.php', 'marketing_batch3_docs.php', 'marketing_batch3_reports.php', 'marketing_v24_workflow.php'] as $mktRouteFile) {
            $mktRoutePath = __DIR__ . '/' . $mktRouteFile;
            if (file_exists($mktRoutePath)) {
                require $mktRoutePath;
            }
        }
    }
);



Route::get('page/{slug}', [PageController::class, 'page'])->name('page');
//-------------------------------FAQ-------------------------------------------
//-------------------------------Line Login-------------------------------------------
Route::get('auth/line', [App\Http\Controllers\SocialAuthController::class, 'redirectToLine'])->name('auth.line');
Route::get('auth/line/mobile-connect', [App\Http\Controllers\SocialAuthController::class, 'mobileLineConnect'])->name('auth.line.mobile.connect');

Route::get('auth/line/callback', [App\Http\Controllers\SocialAuthController::class, 'handleLineCallback'])->name('auth.line.callback');
Route::delete('auth/line/disconnect', [App\Http\Controllers\SocialAuthController::class, 'disconnectLine'])->name('auth.line.disconnect');

Route::impersonate();

// ตัวอัปเดตของ laravel-installer เปิดเส้นทางนี้ไว้โดยไม่ผ่านการตรวจใด ๆ และเขียนไฟล์ storage/installed จึงทับด้วย 404
Route::get('update/final', fn () => abort(404));

Route::fallback(function (Request $request) {
    // ถ้าเป็น API request ให้ส่ง 404
    if (
        $request->expectsJson() ||
        $request->header('Accept') === 'application/json' ||
        $request->ajax() ||
        str_starts_with($request->path(), 'api/')
    ) {
        return response()->json(['error' => 'Route not found'], 404);
    }

    // ถ้าเป็น browser request: มี index.html ให้ส่ง SPA ไม่มีให้ 404
    $indexPath = public_path('index.html');
    if (file_exists($indexPath)) {
        return response(file_get_contents($indexPath), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
    abort(404);
});
