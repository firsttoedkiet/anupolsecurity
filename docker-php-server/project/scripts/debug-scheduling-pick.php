<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Attendance;
use App\Models\Scheduling;
use App\Services\AttendanceFineService;

$att = Attendance::find(51693);
$parentId = 2;

$all = Scheduling::where('guard_id', $att->guard_id)
    ->whereDate('start_date', '<=', '2026-08-22')
    ->whereDate('end_date', '>=', '2026-08-22')
    ->get(['id', 'duty_time', 'client', 'location', 'start_date', 'end_date']);

echo 'schedulings=' . json_encode($all) . PHP_EOL;

$svc = new AttendanceFineService();
$ref = new ReflectionClass($svc);
$m = $ref->getMethod('resolveSchedulingForAttendance');
$m->setAccessible(true);
$picked = $m->invoke($svc, $parentId, $att);
echo 'picked=' . json_encode($picked?->only(['id', 'duty_time', 'client', 'location'])) . PHP_EOL;

if ($picked) {
    echo 'recalcLate=' . $svc->calculateLateFine($parentId, $picked, (string) $att->start_time, (string) $att->date) . PHP_EOL;
    echo 'recalcEarly=' . $svc->calculateEarlyCheckoutFine($parentId, $att) . PHP_EOL;
}

echo 'resolve=' . json_encode($svc->resolveFinesForAttendance($parentId, $att)) . PHP_EOL;
