<?php

namespace App\Console\Commands;

use App\Services\Training\TrainingRecurrenceService;
use Illuminate\Console\Command;

class TrainingExpireEnrollmentsCommand extends Command
{
    protected $signature = 'training:expire-enrollments';

    protected $description = 'Mark expired training enrollments';

    public function handle(TrainingRecurrenceService $service): int
    {
        $n = $service->markExpiredEnrollments();
        $this->info('Expired enrollments: ' . $n);

        return self::SUCCESS;
    }
}
