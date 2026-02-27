<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class ScheduleTorRotation extends Command
{
    protected $signature = 'tor:schedule-rotation';
    protected $description = 'Schedule Tor circuit rotation for IP anonymity';

    public function handle()
    {
        Artisan::call('tor:renew');
        $this->info('Tor circuit rotation scheduled and executed.');
    }
}
