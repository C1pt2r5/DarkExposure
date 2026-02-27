<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Leak;
use App\Models\Team;
use App\Models\Target;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class LeakFactory extends Factory
{
    protected $model = Leak::class;

    protected $titles = [
        'Database Dump - {company} - {count} Records',
        'Credential Stuffing List - {company} Employees',
        'Source Code Repository - {company} Private GitHub',
        'Credit Card BIN List - US Banks 2025',
        'API Keys and Secrets - {company} Infrastructure',
        'Customer Database - {company} - PII Exposed',
        'Internal Documents - {company} Financial Reports',
        'Email Dump - {company} Executive Communications',
        'AWS Credentials Leaked - {company} Production',
        'Bitcoin Wallet Seeds - High Value Targets',
    ];

    protected $sources = ['BreachForums', 'XSS', 'Dread', 'PasteBin', 'Telegram', 'Exploit.in', 'RaidForums Archive'];

    protected $authors = ['darkleaker99', 'nullcrew', 'dbdumper', 'shadowbroker', 'anonleaks', 'datahunter', 'breachmaster'];

    public function definition(): array
    {
        $title = str_replace(
            ['{company}', '{count}'],
            [fake()->company(), fake()->numberBetween(1000, 500000)],
            fake()->randomElement($this->titles)
        );
        
        $content = $this->generateRealisticContent();
        $riskScore = $this->generateWeightedRiskScore();
        
        return [
            'team_id' => Team::factory(),
            'target_id' => null,
            'title' => $title,
            'content' => $content,
            'content_preview' => Str::limit($content, 1000),
            'content_hash' => hash('sha256', $content . fake()->uuid()),
            'language' => 'en',
            'source_forum' => fake()->randomElement($this->sources),
            'source_url' => 'http://' . fake()->lexify('????????????') . '.onion/post/' . fake()->numberBetween(1000, 99999),
            'source_post_id' => (string) fake()->numberBetween(10000, 999999),
            'author_username' => fake()->randomElement($this->authors),
            'author_reputation' => fake()->optional(0.5)->randomElement(['Newcomer', 'Member', 'Trusted', 'Veteran', 'Elite']),
            'author_join_date' => fake()->optional(0.5)->dateTimeBetween('-3 years', 'now'),
            'risk_score' => $riskScore,
            'risk_level' => $this->getRiskLevel($riskScore),
            'risk_factors' => $this->generateRiskFactors($riskScore),
            'status' => fake()->randomElement(['new', 'auto_reviewing', 'confirmed', 'false_positive', 'remediated']),
            'posted_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'discovered_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'confirmed_at' => fake()->optional(0.3)->dateTimeBetween('-7 days', 'now'),
            'remediated_at' => fake()->optional(0.1)->dateTimeBetween('-3 days', 'now'),
            'ai_summary' => $this->generateAISummary($title, $riskScore),
            'ai_provider' => fake()->optional(0.7)->randomElement(['grok', 'claude', 'openai']),
            'extracted_data' => $this->generateExtractedData(),
            'evidence_package_path' => fake()->optional(0.2)->filePath(),
            'view_count' => fake()->numberBetween(0, 100),
            'is_pinned' => fake()->boolean(5),
            'internal_notes' => fake()->optional(0.1)->paragraph(),
            'reviewed_by' => null,
        ];
    }

    protected function generateRealisticContent(): string
    {
        $templates = [
            "Database leaked from internal systems. Contains:\n\n{emails}\n\nPassword hashes: {hashes}\n\nTotal records: {count}",
            "Credential collection compiled from multiple breaches:\n\nUsername:Password pairs:\n{credentials}\n\nMore data available on request.",
            "Source code repository dump:\n\nRepository: {repo}\nFiles: {files}\nCommit history included.\n\nAPI keys found in config files.",
            "PII dump containing:\n- Full names\n- Email addresses\n- Phone numbers\n- Physical addresses\n\nSample:\n{sample}",
        ];

        $template = fake()->randomElement($templates);
        
        $emails = collect(range(1, 10))->map(fn() => fake()->email())->join("\n");
        $credentials = collect(range(1, 10))->map(fn() => fake()->userName() . ':' . fake()->password())->join("\n");
        
        return str_replace(
            ['{emails}', '{hashes}', '{count}', '{credentials}', '{repo}', '{files}', '{sample}'],
            [$emails, '$2y$10$' . fake()->regexify('[a-zA-Z0-9]{53}'), fake()->numberBetween(1000, 100000), $credentials, fake()->slug(), fake()->numberBetween(50, 500), $emails],
            $template
        );
    }

    protected function generateWeightedRiskScore(): int
    {
        $random = fake()->randomFloat(2, 0, 1);
        
        if ($random < 0.10) return fake()->numberBetween(80, 100); // Critical: 10%
        if ($random < 0.30) return fake()->numberBetween(60, 79);  // High: 20%
        if ($random < 0.70) return fake()->numberBetween(40, 59);  // Medium: 40%
        return fake()->numberBetween(0, 39);                       // Low: 30%
    }

    protected function getRiskLevel(int $score): string
    {
        return match (true) {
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
        
        if ($score >= 50) $factors['credentials'] = ['detected' => true, 'confidence' => fake()->randomFloat(2, 0.8, 0.99)];
        if ($score >= 60) $factors['database'] = ['detected' => true, 'confidence' => fake()->randomFloat(2, 0.75, 0.95)];
        if ($score >= 75) $factors['credit_cards'] = ['detected' => true, 'confidence' => fake()->randomFloat(2, 0.85, 0.98)];
        if ($score >= 55) $factors['source_code'] = ['detected' => fake()->boolean(), 'confidence' => fake()->randomFloat(2, 0.6, 0.9)];
        if ($score >= 65) $factors['api_keys'] = ['detected' => fake()->boolean(), 'confidence' => fake()->randomFloat(2, 0.8, 0.95)];
        if ($score >= 85) $factors['ssn'] = ['detected' => fake()->boolean(30), 'confidence' => fake()->randomFloat(2, 0.9, 0.99)];
        
        return $factors;
    }

    protected function generateAISummary(string $title, int $riskScore): array
    {
        return [
            'executive_summary' => fake()->paragraph(),
            'risk_level' => $this->getRiskLevel($riskScore),
            'data_types' => fake()->randomElements(['credentials', 'database', 'credit_cards', 'source_code', 'api_keys'], fake()->numberBetween(1, 3)),
            'affected_entities' => [fake()->domainName(), fake()->email()],
            'recommended_actions' => ['Reset affected passwords', 'Enable 2FA', 'Review access logs', 'Notify affected users'],
            'technical_details' => fake()->sentence(),
            'estimated_records' => fake()->numberBetween(1000, 100000),
            'severity_score' => $riskScore,
            'confidence' => fake()->randomFloat(2, 0.8, 0.99),
            'model_used' => fake()->randomElement(['grok-beta', 'claude-3', 'gpt-4']),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    protected function generateExtractedData(): array
    {
        return [
            'emails' => collect(range(1, fake()->numberBetween(5, 20)))->map(fn() => fake()->email())->toArray(),
            'ip_addresses' => collect(range(1, fake()->numberBetween(2, 5)))->map(fn() => fake()->ipv4())->toArray(),
            'domains' => collect(range(1, fake()->numberBetween(2, 5)))->map(fn() => fake()->domainName())->toArray(),
            'bitcoin_addresses' => fake()->boolean(30) ? [fake()->regexify('[13][a-zA-HJ-NP-Z0-9]{33}')] : [],
            'ethereum_addresses' => fake()->boolean(20) ? ['0x' . fake()->regexify('[a-fA-F0-9]{40}')] : [],
            'phone_numbers' => collect(range(1, fake()->numberBetween(0, 5)))->map(fn() => fake()->phoneNumber())->toArray(),
            'credit_cards_detected' => fake()->numberBetween(0, 100),
            'passwords_detected' => fake()->numberBetween(0, 5000),
        ];
    }

    public function critical(): static
    {
        return $this->state(fn (array $attributes) => [
            'risk_score' => fake()->numberBetween(80, 100),
            'risk_level' => 'critical',
        ]);
    }

    public function withTarget(): static
    {
        return $this->state(fn (array $attributes) => [
            'target_id' => Target::factory(),
        ]);
    }
}