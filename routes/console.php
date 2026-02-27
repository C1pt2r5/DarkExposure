<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tor:renew')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('horizon:snapshot')->everyFiveMinutes();

// Run scrapers for all active targets hourly
// Disabled during initial container setup because it constructs a job
// with a Target instance at load time which may not be available yet.
// Schedule::job(new \App\Jobs\ScrapeDreadForum(null))->hourly();
