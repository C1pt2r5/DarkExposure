<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TeamFactory extends Factory
{
    protected $model = Team::class;

    public function definition(): array
    {
        $company = fake()->company();
        $tier = $this->getWeightedTier();
        
        return [
            'name' => $company,
            'company' => $company,
            'slug' => Str::slug($company) . '-' . Str::random(5),
            'tier' => $tier,
            'daily_searches_limit' => $tier === 'free' ? 3 : ($tier === 'basic' ? 50 : -1),
            'monthly_api_calls_limit' => $tier === 'pro' ? 10000 : ($tier === 'enterprise' ? -1 : ($tier === 'basic' ? 1000 : 0)),
            'domain_limit' => $tier === 'free' ? 1 : ($tier === 'basic' ? 5 : ($tier === 'pro' ? 50 : -1)),
            'whitelabel_enabled' => $tier === 'enterprise',
            'custom_domain' => $tier === 'enterprise' ? 'intel.' . Str::slug($company) . '.com' : null,
            'custom_logo_path' => null,
            'custom_primary_color' => $tier === 'enterprise' ? '#' . fake()->hexColor(6) : null,
            'notification_channels' => ['email'],
            'telegram_chat_id' => fake()->optional(0.3)->numerify('#############'),
            'telegram_bot_token' => null,
            'slack_webhook_url' => fake()->optional(0.2)->url(),
            'custom_webhook_url' => fake()->optional(0.1)->url(),
            'webhook_secret' => fake()->optional(0.1)->sha256(),
            'billing_email' => 'billing@' . Str::slug($company) . '.com',
            'stripe_customer_id' => $tier !== 'free' ? 'cus_' . Str::random(14) : null,
            'trial_ends_at' => $tier === 'free' ? now()->addDays(7) : null,
            'onboarded_at' => fake()->optional(0.8)->dateTimeBetween('-30 days', 'now'),
            'suspended_at' => null,
            'suspension_reason' => null,
            'settings' => [
                'alert_cooldown_minutes' => 30,
                'max_alerts_per_day' => 100,
                'auto_evidence' => true,
                'digest_day' => 'monday',
                'digest_time' => '08:00',
            ],
        ];
    }

    protected function getWeightedTier(): string
    {
        $random = fake()->randomFloat(2, 0, 1);
        
        if ($random < 0.60) return 'free';
        if ($random < 0.80) return 'basic';
        if ($random < 0.95) return 'pro';
        return 'enterprise';
    }

    public function free(): static
    {
        return $this->state(fn (array $attributes) => [
            'tier' => 'free',
            'daily_searches_limit' => 3,
            'monthly_api_calls_limit' => 0,
            'domain_limit' => 1,
            'whitelabel_enabled' => false,
            'stripe_customer_id' => null,
        ]);
    }

    public function pro(): static
    {
        return $this->state(fn (array $attributes) => [
            'tier' => 'pro',
            'daily_searches_limit' => -1,
            'monthly_api_calls_limit' => 10000,
            'domain_limit' => 50,
            'whitelabel_enabled' => false,
        ]);
    }

    public function enterprise(): static
    {
        return $this->state(fn (array $attributes) => [
            'tier' => 'enterprise',
            'daily_searches_limit' => -1,
            'monthly_api_calls_limit' => -1,
            'domain_limit' => -1,
            'whitelabel_enabled' => true,
        ]);
    }
}