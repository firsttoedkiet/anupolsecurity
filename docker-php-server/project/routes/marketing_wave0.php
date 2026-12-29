<?php

use App\Http\Controllers\Marketing\RoleHandoverController;
use App\Http\Controllers\Marketing\UserNotificationController;
use Illuminate\Support\Facades\Route;

// Marketing Wave 0: In-App Notifications
Route::prefix('marketing/notifications')->name('marketing.notifications.')->group(function (): void {
    Route::get('/', [UserNotificationController::class, 'index'])->name('index');
    Route::post('{id}/read', [UserNotificationController::class, 'markRead'])->whereNumber('id')->name('read');
    Route::post('read-all', [UserNotificationController::class, 'markAllRead'])->name('read-all');
    Route::get('all', [UserNotificationController::class, 'all'])->name('all');
    Route::get('{id}/open', [UserNotificationController::class, 'open'])->whereNumber('id')->name('open');
    Route::post('clear-read', [UserNotificationController::class, 'clearRead'])->name('clear-read');
});

// Marketing Wave 0: Role-based Handover
Route::middleware('staff')->prefix('marketing/handover')->name('marketing.handover.')->group(function (): void {
    Route::get('/', [RoleHandoverController::class, 'index'])->name('index');
    Route::post('reassign', [RoleHandoverController::class, 'reassign'])->name('reassign');
});
