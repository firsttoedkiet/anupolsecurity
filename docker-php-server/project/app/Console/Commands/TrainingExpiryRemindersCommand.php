<?php

namespace App\Console\Commands;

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
        $days = (int) config('training.expiry_reminder_days_before', 7);
        $until = Carbon::now()->addDays($days)->endOfDay();

        $q = TrainingEnrollment::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $until)
            ->where('expires_at', '>', Carbon::now())
            ->whereNotIn('status', [
                TrainingEnrollment::STATUS_PASSED,
                TrainingEnrollment::STATUS_EXPIRED,
            ]);

        $count = 0;
        $q->chunkById(200, function ($rows) use (&$count) {
            foreach ($rows as $enrollment) {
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
