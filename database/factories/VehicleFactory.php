<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $region = str_pad(fake()->numberBetween(1, 20), 2, '0', STR_PAD_LEFT);
        $numbers = fake()->numberBetween(100, 999);
        $letters = fake()->lexify('???');
        
        return [
            'id' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'plate_number' => "{$region} KZ {$numbers} {$letters}",
            'country' => 'KZ',
            'type' => fake()->randomElement(['car', 'truck', 'bus', 'motorcycle']),
        ];
    }
}
