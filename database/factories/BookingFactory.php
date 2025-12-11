<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $now = Carbon::now(config('app.timezone'));
        $slotTime = $now->copy()->addDays(fake()->numberBetween(1, 7));
        $slotTime->setTime(fake()->numberBetween(9, 18), fake()->randomElement([0, 15, 30, 45]), 0);
        
        return [
            'id' => (string) Str::uuid(),
            'user_id' => (string) User::factory(),
            'location_id' => Location::factory(),
            'service_id' => Service::factory(),
            'vehicle_id' => fake()->optional(0.7)->passthrough(Vehicle::factory()),
            'slot_time' => $slotTime->toIso8601String(),
            'status' => fake()->randomElement(['pending', 'confirmed', 'completed', 'cancelled']),
            'qr_token' => (string) Str::uuid(),
            'arrived_at' => fake()->optional(0.3)->passthrough(
                $slotTime->copy()->addMinutes(fake()->numberBetween(-10, 10))->toIso8601String()
            ),
            'created_at' => $now->toIso8601String(),
        ];
    }
}
