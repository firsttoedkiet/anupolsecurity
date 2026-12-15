<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Scheduling;
use App\Services\AttendanceFineService;

$svc = new AttendanceFineService();
$s6171 = Scheduling::find(6171);
$s6813 = Scheduling::find(6813);

echo 'day shift 6171 (duty_time=1) late at 19:00: ' . $svc->calculateLateFine(2, $s6171, '19:00:00', '2026-08-22') . PHP_EOL;
echo 'night shift 6813 (duty_time=2) late at 19:00: ' . $svc->calculateLateFine(2, $s6813, '19:00:00', '2026-08-22') . PHP_EOL;
echo 'day shift 6171 late at 07:00:55: ' . $svc->calculateLateFine(2, $s6171, '07:00:55', '2026-08-22') . PHP_EOL;
