<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AlertLog;
use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Keyword;
use App\Models\Leak;
use App\Models\LeakAttachment;
use App\Models\LeakSnapshot;
use App\Models\NotificationPreference;
use App\Models\ScrapeLog;
use App\Models\Search;
use App\Models\Subscription;
use App\Models\Target;
use App\Models\Team;
use App\Models\TorCircuit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Comprehensive Demo Data Seeder
 */
class DemoDataSeeder extends Seeder
{
    protected array $teams = [];
    protected array $users = [];
    protected array $targets = [];

    public function run(): void
    {
        $this->command->info('Seeding comprehensive demo data...');

        DB::transaction(function () {
            $this->createTeams();
            $this->createUsers();
            $this->createTargets();
            $this->createKeywords();
            $this->createLeaks();
            $this->createEvidence();
            $this->createAlertLogs();
            $this->createSubscriptions();
            $this->createInvoices();
            $this->createSearchHistory();
            $this->createTorCircuits();
            $this->createScrapeLogs();
            $this->createAuditLogs();
            $this->createApiTokens();
            $this->createNotificationPreferences();
        });

        $this->command->info('Demo data seeded successfully!');
        $this->command->info('Teams: ' . count($this->teams));
        $this->command->info('Users: ' . array_sum(array_map('count', $this->users)));
        $this->command->info('Targets: ' . array_sum(array_map('count', $this->targets)));
    }

    protected function createTeams(): void
    {
        $teamConfigs = [
            ['name' => 'Acme Corporation', 'tier' => 'enterprise', 'users' => 5],
            ['name' => 'TechStartup Inc', 'tier' => 'pro', 'users' => 3],
            ['name' => 'Global Bank Ltd', 'tier' => 'enterprise', 'users' => 8],
            ['name' => 'Small Business Co', 'tier' => 'basic', 'users' => 2],
            ['name' => 'Free User Test', 'tier' => 'free', 'users' => 1],
        ];

        foreach ($teamConfigs as $config) {
            $this->teams[$config['name']] = Team::create([
                'name' => $config['name'],
                'company' => $config['name'],
                'slug' => Str::slug($config['name']) . '-' . Str::random(5),
                'tier' => $config['tier'],
                'daily_searches_limit' => match($config['tier']) {
                    'free' => 3, 'basic' => 50, default => -1
                },
                'monthly_api_calls_limit' => match($config['tier']) {
                    'free' => 0, 'basic' => 1000, 'pro' => 10000, default => -1
                },
                'domain_limit' => match($config['tier']) {
                    'free' => 1, 'basic' => 5, 'pro' => 50, default => -1
                },
                'whitelabel_enabled' => $config['tier'] === 'enterprise',
                'notification_channels' => ['email', 'telegram'],
                'stripe_customer_id' => $config['tier'] !== 'free' ? 'cus_' . Str::random(14) : null,
                'onboarded_at' => now()->subDays(rand(10, 90)),
                'trial_ends_at' => $config['tier'] === 'free' ? now()->addDays(7) : null,
            ]);
        }
    }

    protected function createUsers(): void
    {
        foreach ($this->teams as $teamName => $team) {
            $this->users[$teamName] = [];
            $roles = ['owner', 'admin', 'analyst', 'viewer'];
            $userCount = match($teamName) {
                'Acme Corporation' => 5,
                'TechStartup Inc' => 3,
                'Global Bank Ltd' => 8,
                'Small Business Co' => 2,
                default => 1
            };

            for ($i = 0; $i < $userCount; $i++) {
                $user = User::create([
                    'name' => fake()->name(),
                    'email' => fake()->unique()->safeEmail(),
                    'email_verified_at' => now(),
                    'password' => bcrypt('password'),
                    'timezone' => fake()->randomElement(['UTC', 'America/New_York', 'Europe/London']),
                ]);

                $team->members()->attach($user->id, [
                    'role' => $roles[min($i, count($roles) - 1)],
                    'accepted_at' => now(),
                ]);

                $this->users[$teamName][] = $user;
            }
        }
    }

    protected function createTargets(): void
    {
        $targetConfigs = [
            'Acme Corporation' => [
                ['type' => 'domain', 'value' => 'acme.com'],
                ['type' => 'domain', 'value' => 'internal.acme.com'],
                ['type' => 'email', 'value' => 'ceo@acme.com'],
                ['type' => 'email', 'value' => 'admin@acme.com'],
                ['type' => 'keyword', 'value' => 'Acme Database'],
                ['type' => 'ip_address', 'value' => '192.168.1.100'],
                ['type' => 'bitcoin_address', 'value' => '1BvBMSEYstWetqTFn5Au4m4GFg7xJaNVN2'],
            ],
            'TechStartup Inc' => [
                ['type' => 'domain', 'value' => 'techstartup.io'],
                ['type' => 'email', 'value' => 'founder@techstartup.io'],
                ['type' => 'keyword', 'value' => 'TechStartup Source Code'],
            ],
            'Global Bank Ltd' => [
                ['type' => 'domain', 'value' => 'globalbank.com'],
                ['type' => 'domain', 'value' => 'secure.globalbank.com'],
                ['type' => 'email', 'value' => 'cfo@globalbank.com'],
                ['type' => 'email', 'value' => 'security@globalbank.com'],
                ['type' => 'keyword', 'value' => 'Global Bank Customers'],
                ['type' => 'keyword', 'value' => 'GB Credit Cards'],
                ['type' => 'ip_address', 'value' => '10.0.0.50'],
            ],
            'Small Business Co' => [
                ['type' => 'domain', 'value' => 'smallbiz.com'],
                ['type' => 'email', 'value' => 'info@smallbiz.com'],
            ],
            'Free User Test' => [
                ['type' => 'domain', 'value' => 'mydomain.net'],
            ],
        ];

        foreach ($targetConfigs as $teamName => $configs) {
            $team = $this->teams[$teamName];
            $this->targets[$teamName] = [];

            foreach ($configs as $config) {
                $target = Target::create([
                    'team_id' => $team->id,
                    'type' => $config['type'],
                    'value' => $config['value'],
                    'normalized_value' => strtolower($config['value']),
                    'is_active' => true,
                    'is_compromised' => fake()->boolean(10),
                    'total_mentions' => fake()->numberBetween(0, 50),
                    'highest_risk_score' => fake()->numberBetween(0, 100),
                    'last_seen_at' => fake()->optional()->dateTimeBetween('-30 days', 'now'),
                ]);

                $this->targets[$teamName][] = $target;
            }
        }
    }

    protected function createKeywords(): void
    {
        foreach ($this->targets as $teamTargets) {
            foreach ($teamTargets as $target) {
                if ($target->type === 'keyword') {
                    Keyword::create([
                        'target_id' => $target->id,
                        'phrase' => $target->value,
                        'normalized_phrase' => strtolower($target->value),
                        'case_sensitive' => false,
                        'regex_enabled' => false,
                        'priority' => fake()->numberBetween(50, 100),
                    ]);
                }
            }
        }
    }

    protected function createLeaks(): void
    {
        $sources = ['BreachForums', 'XSS', 'Dread', 'PasteBin', 'Telegram', 'Exploit.in'];
        $statuses = ['new', 'auto_reviewing', 'confirmed', 'false_positive', 'remediated'];
        $titleTemplates = [
            'Database Dump - {company} - {count} Records',
            'Credential List - {company} Employees',
            'Source Code - {company} Private Repo',
            'Credit Card BIN List - US Banks 2025',
            'API Keys Exposed - {company}',
            'Customer Database - {company}',
        ];

        foreach ($this->teams as $teamName => $team) {
            $leakCount = match($teamName) {
                'Acme Corporation' => 40,
                'Global Bank Ltd' => 60,
                'TechStartup Inc' => 20,
                'Small Business Co' => 10,
                default => 5
            };

            $teamTargets = $this->targets[$teamName] ?? [];

            for ($i = 0; $i < $leakCount; $i++) {
                $target = !empty($teamTargets) ? fake()->randomElement($teamTargets) : null;
                $riskScore = $this->generateWeightedRiskScore();
                $title = str_replace(
                    ['{company}', '{count}'],
                    [$teamName, fake()->numberBetween(1000, 500000)],
                    fake()->randomElement($titleTemplates)
                );

                Leak::create([
                    'team_id' => $team->id,
                    'target_id' => $target?->id,
                    'title' => $title,
                    'content' => $this->generateLeakContent(),
                    'content_preview' => fake()->paragraph(),
                    'content_hash' => hash('sha256', Str::random(100)),
                    'source_forum' => fake()->randomElement($sources),
                    'source_url' => 'http://' . Str::random(16) . '.onion/post/' . rand(1000, 99999),
                    'author_username' => fake()->userName(),
                    'risk_score' => $riskScore,
                    'risk_level' => $this->getRiskLevel($riskScore),
                    'risk_factors' => $this->generateRiskFactors($riskScore),
                    'status' => fake()->randomElement($statuses),
                    'posted_at' => fake()->dateTimeBetween('-30 days', 'now'),
                    'discovered_at' => fake()->dateTimeBetween('-30 days', 'now'),
                    'ai_summary' => ['executive_summary' => fake()->paragraph()],
                    'extracted_data' => ['emails' => [fake()->email()]],
                    'view_count' => fake()->numberBetween(0, 50),
                ]);
            }
        }
    }

    protected function generateLeakContent(): string
    {
        return fake()->paragraphs(3, true) . "\n\n" .
               "Emails found:\n" . collect(range(1, 5))->map(fn() => fake()->email())->join("\n");
    }

    protected function generateWeightedRiskScore(): int
    {
        $rand = fake()->randomFloat(2, 0, 1);
        if ($rand < 0.10) return fake()->numberBetween(80, 100);
        if ($rand < 0.30) return fake()->numberBetween(60, 79);
        if ($rand < 0.70) return fake()->numberBetween(40, 59);
        return fake()->numberBetween(0, 39);
    }

    protected function getRiskLevel(int $score): string
    {
        return match(true) {
            $score >= 80 => 'critical',
            $score >= 60 => 'high',
            $score >= 40 => 'medium',
            $score >= 20 => 'low',
            default => 'info',
        };
    }

    protected function generateRiskFactors(int $score): array
    {
        $factors = [];
        if ($score >= 50) $factors['credentials'] = ['detected' => true];
        if ($score >= 60) $factors['database'] = ['detected' => true];
        if ($score >= 75) $factors['credit_cards'] = ['detected' => true];
        return $factors;
    }

    protected function createEvidence(): void
    {
        $leaks = Leak::all()->take(50);

        foreach ($leaks as $leak) {
            if (fake()->boolean(30)) {
                LeakSnapshot::create([
                    'leakable_type' => Leak::class,
                    'leakable_id' => $leak->id,
                    'storage_disk' => 's3',
                    'storage_path' => 'snapshots/' . $leak->id . '.png',
                    'filename' => $leak->id . '.png',
                    'mime_type' => 'image/png',
                    'size_bytes' => fake()->numberBetween(50000, 500000),
                    'ocr_text' => fake()->optional()->paragraph(),
                    'snapshot_type' => 'fullpage',
                    'captured_at' => now(),
                ]);
            }

            if (fake()->boolean(20)) {
                LeakAttachment::create([
                    'leakable_type' => Leak::class,
                    'leakable_id' => $leak->id,
                    'storage_disk' => 's3',
                    'storage_path' => 'attachments/' . $leak->id . '.zip',
                    'original_filename' => 'data_dump.zip',
                    'sanitized_filename' => $leak->id . '.zip',
                    'mime_type' => 'application/zip',
                    'extension' => 'zip',
                    'size_bytes' => fake()->numberBetween(100000, 10000000),
                    'sha256_hash' => hash('sha256', Str::random(50)),
                    'malware_scan_status' => 'clean',
                ]);
            }
        }
    }

    protected function createAlertLogs(): void
    {
        $leaks = Leak::all();

        foreach ($leaks as $leak) {
            if ($leak->risk_score >= 60 && fake()->boolean(70)) {
                AlertLog::create([
                    'team_id' => $leak->team_id,
                    'leak_id' => $leak->id,
                    'channel' => fake()->randomElement(['email', 'telegram', 'slack']),
                    'recipient' => fake()->email(),
                    'subject' => 'High Risk Leak Detected',
                    'status' => fake()->randomElement(['sent', 'delivered', 'failed']),
                    'queued_at' => now(),
                    'sent_at' => fake()->optional()->dateTimeBetween('-1 day', 'now'),
                ]);
            }
        }
    }

    protected function createSubscriptions(): void
    {
        foreach ($this->teams as $team) {
            if ($team->tier !== 'free') {
                Subscription::create([
                    'team_id' => $team->id,
                    'plan' => $team->tier,
                    'amount' => match($team->tier) {
                        'basic' => 49, 'pro' => 199, 'enterprise' => 499, default => 0
                    },
                    'currency' => 'usd',
                    'billing_cycle' => fake()->randomElement(['monthly', 'yearly']),
                    'status' => 'active',
                    'current_period_start' => now()->startOfMonth(),
                    'current_period_end' => now()->endOfMonth(),
                ]);
            }
        }
    }

    protected function createInvoices(): void
    {
        Subscription::all()->each(function ($subscription) {
            for ($i = 0; $i < 3; $i++) {
                Invoice::create([
                    'team_id' => $subscription->team_id,
                    'subscription_id' => $subscription->id,
                    'number' => 'INV-' . date('Y') . '-' . str_pad(rand(1, 9999), 5, '0', STR_PAD_LEFT),
                    'subtotal' => $subscription->amount,
                    'tax' => $subscription->amount * 0.1,
                    'total' => $subscription->amount * 1.1,
                    'currency' => 'usd',
                    'status' => 'paid',
                    'paid_at' => now()->subMonths($i),
                ]);
            }
        });
    }

    protected function createSearchHistory(): void
    {
        foreach ($this->teams as $team) {
            $count = match($team->tier) {
                'enterprise' => 100, 'pro' => 50, 'basic' => 20, default => 5
            };

            for ($i = 0; $i < $count; $i++) {
                Search::create([
                    'team_id' => $team->id,
                    'query' => fake()->words(2, true),
                    'query_hash' => hash('sha256', fake()->word()),
                    'search_type' => fake()->randomElement(['full_text', 'email_check', 'domain_check']),
                    'results_count' => fake()->numberBetween(0, 50),
                    'hit_paywall' => $team->tier === 'free' && fake()->boolean(30),
                ]);
            }
        }
    }

    protected function createTorCircuits(): void
    {
        for ($i = 0; $i < 10; $i++) {
            TorCircuit::create([
                'circuit_id' => Str::random(20),
                'exit_node_ip' => fake()->ipv4(),
                'exit_node_country' => fake()->countryCode(),
                'requests_count' => fake()->numberBetween(0, 200),
                'bytes_transferred' => fake()->numberBetween(1000000, 100000000),
                'is_active' => fake()->boolean(70),
                'health_status' => fake()->randomElement(['healthy', 'slow', 'failing']),
                'created_at' => now()->subHours(rand(1, 24)),
                'renewed_at' => now(),
            ]);
        }
    }

    protected function createScrapeLogs(): void
    {
        $sources = ['BreachForums', 'XSS', 'Dread', 'Telegram'];

        for ($i = 0; $i < 30; $i++) {
            ScrapeLog::create([
                'source' => fake()->randomElement($sources),
                'scraper_class' => 'App\\Jobs\\Scrape' . fake()->randomElement(['BreachForums', 'XSS', 'Dread']),
                'status' => fake()->randomElement(['completed', 'failed', 'partial']),
                'pages_scraped' => fake()->numberBetween(1, 50),
                'posts_found' => fake()->numberBetween(0, 200),
                'posts_matched' => fake()->numberBetween(0, 50),
                'leaks_created' => fake()->numberBetween(0, 20),
                'duration_seconds' => fake()->numberBetween(10, 300),
                'started_at' => now()->subDays(rand(0, 7)),
                'completed_at' => now(),
            ]);
        }
    }

    protected function createAuditLogs(): void
    {
        $actions = ['leak.viewed', 'target.created', 'user.invited', 'settings.updated'];

        foreach ($this->users as $teamUsers) {
            foreach ($teamUsers as $user) {
                for ($i = 0; $i < 5; $i++) {
                    AuditLog::create([
                        'user_id' => $user->id,
                        'action' => fake()->randomElement($actions),
                        'description' => fake()->sentence(),
                        'ip_hash' => hash('sha256', fake()->ipv4()),
                        'created_at' => now()->subDays(rand(0, 30)),
                    ]);
                }
            }
        }
    }

    protected function createApiTokens(): void
    {
        foreach ($this->teams as $teamName => $team) {
            if ($team->tier !== 'free' && !empty($this->users[$teamName])) {
                ApiToken::create([
                    'team_id' => $team->id,
                    'user_id' => $this->users[$teamName][0]->id,
                    'name' => 'Production API Key',
                    'token' => hash('sha256', Str::random(40)),
                    'abilities' => ['leaks:read', 'targets:read'],
                ]);
            }
        }
    }

    protected function createNotificationPreferences(): void
    {
        foreach ($this->users as $teamUsers) {
            foreach ($teamUsers as $user) {
                NotificationPreference::create([
                    'user_id' => $user->id,
                    'team_id' => $user->teams()->first()->id,
                    'email_enabled' => true,
                    'email_frequency' => 'instant',
                    'minimum_risk_score' => 50,
                    'notify_on_new_leak' => true,
                    'notify_on_status_change' => true,
                ]);
            }
        }
    }
}