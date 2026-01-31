<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Run scheduled workflows every minute
        $schedule->command('workflow:run-scheduled')
            ->everyMinute()
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/scheduler.log'));

        // Calculate workflow metrics every 5 minutes
        $schedule->command('workflow:metrics')
            ->everyFiveMinutes()
            ->runInBackground();

        // Cleanup old workflow data daily at 3 AM
        $schedule->command('workflow:cleanup')
            ->dailyAt('03:00')
            ->runInBackground();

        // Horizon snapshot for metrics
        $schedule->command('horizon:snapshot')
            ->everyFiveMinutes();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
