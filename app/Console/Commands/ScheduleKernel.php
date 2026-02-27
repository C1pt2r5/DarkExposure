<?php

namespace App\Console\Commands;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class ScheduleKernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('scraping:schedule')->everyFifteenMinutes();
        $schedule->command('tor:schedule-rotation')->hourly();
    }
}
