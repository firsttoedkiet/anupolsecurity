<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Attendance;
use App\Models\User;

$user = User::where('type', 'security guard')->where('name', 'like', '%อาทิตย์%')->first();
if (!$user) {
    echo "not found\n";
    exit(1);
}

$rows = Attendance::where('guard_id', $user->id)
    ->whereBetween('date', ['2026-07-16', '2026-07-31'])
    ->whereNotNull('end_time')
    ->orderBy('date')
    ->get(['date', 'start_time', 'end_time']);

$exact0700 = 0;
$other = 0;
foreach ($rows as $r) {
    $out = substr((string) $r->end_time, 0, 8);
    if ($out === '07:00:00') {
        $exact0700++;
    } else {
        $other++;
        echo "{$r->date} in={$r->start_time} out={$r->end_time}\n";
    }
}
echo "total={$rows->count()} exact_07:00={$exact0700} other={$other}\n";
