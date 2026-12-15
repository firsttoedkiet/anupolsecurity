<?php

namespace App\Console\Commands;

use App\Services\Training\TrainingRecurrenceService;
use Illuminate\Console\Command;

class TrainingRecurrenceCommand extends Command
{
    protected $signature = 'training:recurrence';

    protected $description = 'Sync recurring training enrollments for current period';

    public function handle(TrainingRecurrenceService $service): int
    {
        $n = $service->ensureCurrentPeriodEnrollments();
        $this->info('Processed courses: ' . $n);

        return self::SUCCESS;
    }
}
