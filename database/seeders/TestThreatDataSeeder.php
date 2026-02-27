<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use App\Models\Leak;

class TestThreatDataSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/sample_leaks.json');

        if (!file_exists($path)) {
            $this->command->error("Sample leaks file not found: $path");
            return;
        }

        $json = json_decode(file_get_contents($path), true);

        if (!is_array($json)) {
            $this->command->error('Sample leaks JSON is invalid.');
            return;
        }

        foreach ($json as $item) {
            // Ensure minimal fields exist
            $data = array_merge([
                'source_url' => $item['source_url'] ?? null,
                'source_type' => $item['source_type'] ?? 'unknown',
                'title' => $item['title'] ?? 'Untitled',
                'description' => $item['description'] ?? null,
                'content' => $item['content'] ?? null,
                'discovered_at' => $item['discovered_at'] ?? now(),
                'severity' => $item['severity'] ?? 'low',
                'has_credentials' => $item['has_credentials'] ?? false,
                'has_pii' => $item['has_pii'] ?? false,
                'has_source_code' => $item['has_source_code'] ?? false,
                'metadata' => $item['metadata'] ?? null,
                'summary' => $item['summary'] ?? null,
                'source_forum' => $item['source_forum'] ?? null,
                'risk_score' => $item['risk_score'] ?? 0,
            ], $item);

            $leak = Leak::create($data);

            // Calculate and persist risk score using model helper
            try {
                $leak->calculateRiskScore();
            } catch (\Throwable $e) {
                // If calculation fails, ignore for test seeder
            }
        }

        $this->command->info('Test threat data seeded.');
    }
}
