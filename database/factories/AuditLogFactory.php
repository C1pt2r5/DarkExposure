<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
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
            'user_id' => User::factory(),
            'action' => $this->faker->randomElement(['created', 'updated', 'deleted', 'viewed']),
            'model_type' => $this->faker->randomElement(['Leak', 'Target', 'Keyword', 'User']),
            'model_id' => $this->faker->uuid(),
            'old_values' => null,
            'new_values' => [
                'field1' => $this->faker->word(),
                'field2' => $this->faker->word(),
            ],
            'description' => $this->faker->sentence(),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
        ];
    }
}
