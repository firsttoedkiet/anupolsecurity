<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('notify:late-absent-line')->everyMinute();
        $schedule->command('training:recurrence')->dailyAt('01:00');
        $schedule->command('training:expire-enrollments')->dailyAt('02:00');
        $schedule->command('training:expiry-reminders')->dailyAt('08:00');
        $schedule->command('marketing:send-followup-alerts')->dailyAt('08:00');
        $schedule->command('delegations:sync-status')->everyFiveMinutes();
        $schedule->command('line:executive-digest')->dailyAt('09:00');
        $schedule->command('warehouse:check-low-stock')->dailyAt('07:30');
        $schedule->command('warehouse:check-emergency-po')->dailyAt('08:00');
        $schedule->command('warehouse:remind-stock-count')->dailyAt('08:00');
        $schedule->command('warehouse:check-overdue-vendor-invoices')->dailyAt('08:00');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
