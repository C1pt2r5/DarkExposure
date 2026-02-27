<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Target;
use App\Models\Leak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $client = Client::create([
            'name' => 'Acme Corp Security',
            'company' => 'Acme Corporation',
            'email' => 'security@acme-corp.com',
            'status' => 'active',
            'priority' => 'high',
            'notification_channels' => ['email', 'slack'],
        ]);

        $targets = [
            ['type' => 'domain', 'value' => 'acme-corp.com'],
            ['type' => 'email_pattern', 'value' => '*@acme-corp.com'],
            ['type' => 'keyword_phrase', 'value' => 'Acme Internal Database'],
        ];

        foreach ($targets as $t) {
            $target = $client->targets()->create($t);

            // Generate some fake leaks
            Leak::create([
                'client_id' => $client->id,
                'target_id' => $target->id,
                'title' => "Internal Employee Data found on BreachForums",
                'content' => "A large database containing passwords and emails for {$client->company} was found...",
                'source_type' => 'breachforums',
                'source_forum' => 'BreachForums v3',
                'source_url' => 'http://breached...onion/thread/12345',
                'risk_score' => rand(70, 95),
                'severity' => 'critical',
                'status' => 'new',
                'has_credentials' => true,
                'discovered_at' => now()->subDays(rand(1, 10)),
                'hash' => Str::random(64),
            ]);
        }
    }
}
