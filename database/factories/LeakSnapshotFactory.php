<?php

namespace Database\Factories;

use App\Models\Leak;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LeakSnapshot>
 */
class LeakSnapshotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'leakable_type' => Leak::class,
            'leakable_id' => Leak::factory(),
            'path' => 'snapshots/' . fake()->uuid() . '.jpg',
            'url' => fake()->imageUrl(),
            'file_size' => fake()->numberBetween(1024, 5242880),
            'ocr_text' => fake()->boolean() ? fake()->paragraph() : null,
        ];
    }
}
