<?php

namespace Database\Factories;

use App\Models\Webhook;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Webhook>
 */
class WebhookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => 'Test Webhook ' . $this->faker->word(),
            'url' => 'https://' . $this->faker->domainName() . '/webhook',
            'secret' => Webhook::generateSecret(),
            'events' => ['leak.detected', 'alert.triggered'],
            'is_active' => true,
            'headers' => [],
            'retry_count' => 3,
            'timeout' => 30,
        ];
    }

    /**
     * Indicate that webhook is inactive
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
