<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SeedTestThreatData extends Command
{
    protected $signature = 'threat:seed-test-data';

    protected $description = 'Seed the database with test threat intelligence data (sample leaks)';

    public function handle(): int
    {
        $this->call('db:seed', ['--class' => \Database\Seeders\TestThreatDataSeeder::class]);

        $this->info('Seeding completed.');
        return 0;
    }
}
