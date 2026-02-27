<?php

namespace Database\Factories;

use App\Models\Keyword;
use App\Models\Target;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Keyword>
 */
class KeywordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'target_id' => Target::factory(),
            'keyword' => fake()->word(),
            'priority' => fake()->numberBetween(1, 5),
            'case_sensitive' => fake()->boolean(20),
            'exact_match' => fake()->boolean(10),
        ];
    }
}
