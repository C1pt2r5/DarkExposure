<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Target;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class TargetFactory extends Factory
{
    protected $model = Target::class;

    protected $domains = ['acme.com', 'techcorp.io', 'globalbank.com', 'startup.co', 'enterprise.net'];
    protected $types = ['domain', 'email', 'username', 'keyword', 'ip_address', 'bitcoin_address'];

    public function definition(): array
    {
        $type = fake()->randomElement($this->types);
        $value = $this->generateValueByType($type);

        return [
            'team_id' => Team::factory(),
            'type' => $type,
            'value' => $value,
            'normalized_value' => strtolower($value),
            'label' => fake()->optional(0.6)->words(3, true),
            'is_active' => true,
            'is_compromised' => fake()->boolean(10),
            'first_seen_at' => fake()->optional(0.7)->dateTimeBetween('-90 days', 'now'),
            'last_seen_at' => fake()->optional(0.8)->dateTimeBetween('-30 days', 'now'),
            'total_mentions' => fake()->numberBetween(0, 100),
            'highest_risk_score' => fake()->numberBetween(0, 100),
            'match_config' => ['case_sensitive' => false, 'match_subdomains' => true, 'variations' => []],
            'metadata' => ['notes' => fake()->optional()->sentence()],
        ];
    }

    protected function generateValueByType(string $type): string
    {
        return match ($type) {
            'domain' => fake()->randomElement($this->domains),
            'email' => fake()->userName() . '@' . fake()->randomElement($this->domains),
            'username' => fake()->userName(),
            'keyword' => fake()->randomElement(['database', 'credentials', 'leaked', 'breach', 'password']),
            'ip_address' => fake()->ipv4(),
            'bitcoin_address' => fake()->regexify('[13][a-zA-HJ-NP-Z0-9]{33}'),
            default => fake()->word(),
        };
    }

    public function domain(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'domain',
            'value' => fake()->domainName(),
            'normalized_value' => strtolower(fake()->domainName()),
        ]);
    }

    public function email(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'email',
            'value' => fake()->safeEmail(),
            'normalized_value' => strtolower(fake()->safeEmail()),
        ]);
    }

    public function compromised(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_compromised' => true,
            'highest_risk_score' => fake()->numberBetween(70, 100),
        ]);
    }
}