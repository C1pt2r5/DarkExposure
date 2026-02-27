<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Target;
use App\Jobs\ScrapeTargetJob;

class ScheduleScraping extends Command
{
    protected $signature = 'scraping:schedule';
    protected $description = 'Dispatch scheduled scraping jobs for all targets';

    public function handle()
    {
        $targets = Target::where('enabled', true)->get();
        foreach ($targets as $target) {
            dispatch(new ScrapeTargetJob($target));
        }
        $this->info('Scraping jobs dispatched for all enabled targets.');
    }
}
