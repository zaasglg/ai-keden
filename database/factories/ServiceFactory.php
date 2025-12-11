<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'location_id' => Location::factory(),
            'name_kz' => fake()->words(3, true),
            'name_ru' => fake()->words(3, true),
            'price' => fake()->numberBetween(0, 10000),
            'slot_duration_min' => fake()->randomElement([15, 30, 45, 60]),
        ];
    }
}
