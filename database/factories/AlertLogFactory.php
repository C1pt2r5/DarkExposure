<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Leak;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AlertLog>
 */
class AlertLogFactory extends Factory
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
            'alertable_type' => Leak::class,
            'alertable_id' => Leak::factory(),
            'channel' => fake()->randomElement(['email', 'telegram', 'slack']),
            'recipient' => fake()->safeEmail(),
            'title' => fake()->sentence(),
            'message' => fake()->paragraph(),
            'status' => fake()->randomElement(['sent', 'failed']),
            'priority' => fake()->randomElement(['medium', 'high', 'critical']),
            'sent_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'payload' => ['foo' => 'bar'],
        ];
    }
}
