<?php

namespace Database\Factories;

use App\Models\Leak;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LeakAttachment>
 */
class LeakAttachmentFactory extends Factory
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
            'path' => 'attachments/' . fake()->uuid() . '.zip',
            'original_name' => fake()->word() . '.zip',
            'mime_type' => 'application/zip',
            'size' => fake()->numberBetween(1024, 1073741824),
            'hash' => fake()->sha256(),
            'is_encrypted' => fake()->boolean(20),
        ];
    }
}
