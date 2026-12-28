<?php

namespace App\Console\Commands;

use App\Models\GeneralSetting;
use App\Models\Training\TrainingEnrollment;
use App\Models\User;
use App\Notifications\TrainingExpiryReminderNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class TrainingExpiryRemindersCommand extends Command
{
    protected $signature = 'training:expiry-reminders';

    protected $description = 'Send notifications before training enrollment expires';

    public function handle(): int
    {
        $defaultDays = (int) config('training.expiry_reminder_days_before', 7);

        // TOR SYS-05: ตั้ง expiry_warn_days ราย tenant ได้ — ขยาย window query ถึงค่า max แล้วกรองซ้ำต่อ tenant
        $warnDays = [];
        try {
            foreach (GeneralSetting::query()->whereNotNull('expiry_warn_days')->get(['parent_id', 'expiry_warn_days']) as $row) {
                $d = (int) $row->expiry_warn_days;
                if ($d > 0) {
                    $warnDays[(int) $row->parent_id] = $d;
                }
            }
        } catch (\Throwable $e) {
            // คอลัมน์ยังไม่ migrate — ใช้ default ทั้งระบบ
        }

        $maxDays = max($defaultDays, ...array_values($warnDays));
        $until = Carbon::now()->addDays($maxDays)->endOfDay();

        $q = TrainingEnrollment::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $until)
            ->where('expires_at', '>', Carbon::now())
            ->whereNotIn('status', [
                TrainingEnrollment::STATUS_PASSED,
                TrainingEnrollment::STATUS_EXPIRED,
            ]);

        $count = 0;
        $q->chunkById(200, function ($rows) use (&$count, $warnDays, $defaultDays) {
            foreach ($rows as $enrollment) {
                $tenantDays = $warnDays[(int) $enrollment->parent_id] ?? $defaultDays;
                $tenantUntil = Carbon::now()->addDays($tenantDays)->endOfDay();
                if ($enrollment->expires_at > $tenantUntil) {
                    continue;
                }

                $user = User::query()->find($enrollment->user_id);
                if ($user) {
                    $user->notify(new TrainingExpiryReminderNotification($enrollment));
                    $count++;
                }
            }
        });

        $this->info('Reminders queued: ' . $count);

        return self::SUCCESS;
    }
}
