<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Attendance;
use App\Models\GeneralSetting;
use App\Models\User;
use App\Services\AttendanceFineService;

$user = User::where('type', 'security guard')
    ->where('name', 'like', '%อาทิตย์%')
    ->first();

if (!$user) {
    echo "user not found\n";
    exit(1);
}

echo "user_id={$user->id} name={$user->name}\n";
$gs = GeneralSetting::getForParent((int) $user->parent_id);
echo 'rate_fine=' . ($gs['rate_fine'] ?? '?') . ' rate_fine_early_checkout=' . ($gs['rate_fine_early_checkout'] ?? '?') . "\n";

$rows = Attendance::where('guard_id', $user->id)
    ->whereBetween('date', ['2026-07-16', '2026-07-31'])
    ->orderBy('date')
    ->orderBy('id')
    ->get();

$svc = new AttendanceFineService();
$totalLate = 0;
$totalEarly = 0;

foreach ($rows as $r) {
    $fines = $svc->resolveFinesForAttendance((int) $user->parent_id, $r);
    $totalLate += $fines['late_fine'];
    $totalEarly += $fines['early_checkout_fine'];
    echo "{$r->date} in={$r->start_time} out={$r->end_time} db_late={$r->late_fine} db_early={$r->early_checkout_fine} resolved_late={$fines['late_fine']} resolved_early={$fines['early_checkout_fine']}\n";
}

echo "rows={$rows->count()} total_late={$totalLate} total_early={$totalEarly}\n";
