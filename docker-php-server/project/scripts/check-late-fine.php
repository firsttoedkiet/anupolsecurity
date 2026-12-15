<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Attendance;
use App\Models\DutyWorkingTime;
use App\Models\GeneralSetting;
use App\Models\GeneralSettingShiftNotification;
use App\Models\Guard;
use App\Models\Scheduling;
use App\Services\AttendanceFineService;
use App\Services\GuardAttendanceCheckoutTimeService;
use Carbon\Carbon;
use App\Models\User;

$name = $argv[1] ?? 'ประพจน์';
$date = $argv[2] ?? '2026-08-22';

$user = User::where('type', 'security guard')
    ->where('name', 'like', '%' . $name . '%')
    ->first();

if (!$user) {
    $guardOnly = Guard::where('first_name', 'like', '%' . $name . '%')
        ->orWhere('last_name', 'like', '%' . $name . '%')
        ->first();
    if ($guardOnly) {
        $user = User::find($guardOnly->user_id);
    }
}

if (!$user) {
    echo "guard user not found\n";
    exit(1);
}

$parentId = (int) $user->parent_id;
echo "user_id={$user->id} name={$user->name} parent={$parentId}\n";

$rows = Attendance::where('guard_id', $user->id)->whereDate('date', $date)->get(['id', 'start_time', 'end_time', 'late_fine', 'early_checkout_fine']);
echo 'all_rows=' . json_encode($rows, JSON_UNESCAPED_UNICODE) . "\n";

$att = Attendance::where('guard_id', $user->id)
    ->whereDate('date', $date)
    ->orderByDesc('id')
    ->first();

if (!$att) {
    echo "attendance not found for {$date}\n";
    exit(1);
}

echo 'attendance=' . json_encode($att->only([
    'id', 'date', 'start_time', 'end_time', 'late_fine', 'early_checkout_fine', 'client', 'location',
]), JSON_UNESCAPED_UNICODE) . "\n";

$allSched = Scheduling::where('guard_id', $user->id)
    ->whereDate('start_date', '<=', $date)
    ->whereDate('end_date', '>=', $date)
    ->where('client', $att->client)
    ->where('location', $att->location)
    ->get(['id', 'duty_time', 'client', 'location']);
echo 'all_schedulings=' . json_encode($allSched, JSON_UNESCAPED_UNICODE) . "\n";

$dayName = Carbon::parse($date)->locale('en')->dayName;
$notifyRows = GeneralSettingShiftNotification::where('parent_id', $parentId)->get(['duty_time_id', 'late_notify']);
echo 'shift_notifications=' . json_encode($notifyRows, JSON_UNESCAPED_UNICODE) . "\n";

$dayDuties = DutyWorkingTime::query()
    ->where('day', $dayName)
    ->where(function ($q) use ($parentId) {
        $q->where('parent_id', $parentId)->orWhere('parent_id', 0);
    })
    ->get(['duty_time_id', 'from_time', 'to_time', 'parent_id']);
echo "duty_working_{$dayName}=" . json_encode($dayDuties, JSON_UNESCAPED_UNICODE) . "\n";

$guardSvc = app(GuardAttendanceCheckoutTimeService::class);
$resolvedDuty = $guardSvc->resolveDutyWorkingForAttendance($att);
echo 'resolved_duty=' . json_encode($resolvedDuty ? [
    'duty_time_id' => $resolvedDuty->duty_time_id,
    'from' => $resolvedDuty->from_time,
    'to' => $resolvedDuty->to_time,
] : null, JSON_UNESCAPED_UNICODE) . "\n";

$svc = app(AttendanceFineService::class);
$sched = $svc->resolveSchedulingForAttendance($parentId, $att);
echo 'picked_scheduling=' . json_encode($sched ? [
    'id' => $sched->id ?? null,
    'duty_time' => $sched->duty_time,
] : null, JSON_UNESCAPED_UNICODE) . "\n";

$fines = $svc->resolveFinesForAttendance($parentId, $att);
echo 'resolved_fines=' . json_encode($fines) . "\n";

$gs = GeneralSetting::getForParent($parentId);
echo 'rate_fine=' . ($gs['rate_fine'] ?? 'null') . "\n";
