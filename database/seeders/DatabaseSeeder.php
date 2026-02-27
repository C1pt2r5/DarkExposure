<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
use App\Models\AlertLog;
use App\Models\Leak;
use App\Models\LeakAttachment;
use App\Models\LeakSnapshot;
use App\Models\Target;
use App\Models\Keyword;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create 5 Teams
        $teams = Team::factory(5)->create();

        $teams->each(function ($team) {
            // Create 1-3 users per team
            User::factory(rand(1, 3))->for($team)->create();

            // Each Team has 3-5 Targets
            $targets = Target::factory(rand(3, 5))->create(['team_id' => $team->id]);

            $targets->each(function ($target) use ($team) {
                // Each Target has 2-4 Keywords
                Keyword::factory(rand(2, 4))->create(['target_id' => $target->id]);

                // Create some Leaks for this target
                $leaks = Leak::factory(rand(1, 3))->create([
                    'team_id' => $team->id,
                    'target_id' => $target->id,
                ]);

                $leaks->each(function ($leak) use ($team) {
                    // Attach Snapshots
                    if (rand(0, 1)) {
                        LeakSnapshot::factory()->create([
                            'leakable_type' => Leak::class,
                            'leakable_id' => $leak->id,
                        ]);
                    }

                    // Attach Files
                    if (rand(0, 1)) {
                        LeakAttachment::factory()->create([
                            'leakable_type' => Leak::class,
                            'leakable_id' => $leak->id,
                        ]);
                    }

                    // Create Alert Logs
                    AlertLog::factory(rand(0, 2))->create([
                        'team_id' => $team->id,
                        'alertable_type' => Leak::class,
                        'alertable_id' => $leak->id,
                    ]);
                });
            });
        });
    }
}
