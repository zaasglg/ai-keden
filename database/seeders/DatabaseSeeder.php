<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('🌱 Starting database seeding...');

        // 1. Create fixed users for testing
        $this->command->info('👤 Creating fixed users...');
        $this->createFixedUsers();

        // 2. Create locations (Kazakhstan border posts)
        $this->command->info('📍 Creating locations...');
        $locations = $this->createLocations();

        // 3. Create services for each location
        $this->command->info('🔧 Creating services...');
        $services = $this->createServices($locations);

        // 4. Create vehicles for driver
        $this->command->info('🚗 Creating vehicles...');
        $vehicles = $this->createVehicles();

        // 5. Create random bookings
        $this->command->info('📅 Creating bookings...');
        $this->createBookings($services, $vehicles);

        $this->command->info('✅ Database seeding completed!');
    }

    /**
     * Create fixed users for testing
     */
    private function createFixedUsers(): void
    {
        // Admin user
        User::updateOrCreate(
            ['email' => 'admin@keden.kz'],
            [
                'id' => 1, // Keep existing ID if exists
                'name' => 'Администратор',
                'phone' => '+77001112233',
                'password' => Hash::make('password'),
                'role' => UserRole::ADMIN,
                'email_verified_at' => now(),
            ]
        );

        // Inspector user
        User::updateOrCreate(
            ['email' => 'inspector@keden.kz'],
            [
                'name' => 'Инспектор КПП',
                'phone' => '+77005556677',
                'password' => Hash::make('password'),
                'role' => UserRole::INSPECTOR,
                'email_verified_at' => now(),
            ]
        );

        // Driver user
        User::updateOrCreate(
            ['email' => 'driver@keden.kz'],
            [
                'name' => 'Водитель Тестовый',
                'phone' => '+77771234567',
                'password' => Hash::make('password'),
                'role' => UserRole::DRIVER,
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('   ✓ Created: admin@keden.kz (password: password)');
        $this->command->info('   ✓ Created: inspector@keden.kz (password: password)');
        $this->command->info('   ✓ Created: driver@keden.kz (password: password)');
    }

    /**
     * Create realistic Kazakhstan border post locations
     */
    private function createLocations(): array
    {
        $locationsData = [
            [
                'name' => 'Nur Zholy',
                'address' => 'Пограничный переход Нур Жолы',
                'city' => 'Алматинская область',
                'latitude' => 44.1667,
                'longitude' => 80.2500,
                'start_time' => '09:00',
                'end_time' => '21:00',
                'is_active' => true,
            ],
            [
                'name' => 'Korday',
                'address' => 'Пограничный переход Кордай',
                'city' => 'Жамбылская область',
                'latitude' => 43.0333,
                'longitude' => 75.3167,
                'start_time' => '00:00',
                'end_time' => '23:59',
                'is_active' => true,
            ],
            [
                'name' => 'Yallama / B.Konysbaeva',
                'address' => 'Пограничный переход Яллама / Б. Конысбаева',
                'city' => 'Южно-Казахстанская область',
                'latitude' => 41.2000,
                'longitude' => 69.3000,
                'start_time' => '09:00',
                'end_time' => '21:00',
                'is_active' => true,
            ],
        ];

        $locations = [];
        foreach ($locationsData as $data) {
            $location = Location::updateOrCreate(
                ['name' => $data['name']],
                array_merge($data, ['id' => (string) Str::uuid()])
            );
            $locations[] = $location;
            $this->command->info("   ✓ Created location: {$location->name}");
        }

        return $locations;
    }

    /**
     * Create services for each location
     */
    private function createServices(array $locations): array
    {
        $servicesData = [
            [
                'name_kz' => 'Кезекке тіркелу (Көлік)',
                'name_ru' => 'Регистрация в очередь (Автомобиль)',
                'price' => 0,
                'slot_duration_min' => 30,
            ],
            [
                'name_kz' => 'Жылдам жүк өткізу',
                'name_ru' => 'Экспресс прохождение груза',
                'price' => 5000, // 5000 тиын = 50 тенге
                'slot_duration_min' => 45,
            ],
            [
                'name_kz' => 'Құжат тапсыру',
                'name_ru' => 'Подача документов',
                'price' => 0,
                'slot_duration_min' => 15,
            ],
        ];

        $allServices = [];
        foreach ($locations as $location) {
            foreach ($servicesData as $serviceData) {
                $service = Service::create(array_merge($serviceData, [
                    'id' => (string) Str::uuid(),
                    'location_id' => $location->id,
                ]));
                $allServices[] = $service;
            }
            $this->command->info("   ✓ Created 3 services for: {$location->name}");
        }

        return $allServices;
    }

    /**
     * Create vehicles for driver user
     */
    private function createVehicles(): array
    {
        $driver = User::where('email', 'driver@keden.kz')->first();
        
        if (!$driver) {
            $this->command->warn('   ⚠ Driver user not found, skipping vehicles');
            return [];
        }

        $vehiclesData = [
            [
                'plate_number' => '01 KZ 123 ABC',
                'country' => 'KZ',
                'type' => 'car',
            ],
            [
                'plate_number' => '02 KZ 456 DEF',
                'country' => 'KZ',
                'type' => 'truck',
            ],
        ];

        $vehicles = [];
        foreach ($vehiclesData as $data) {
            $vehicle = Vehicle::updateOrCreate(
                ['plate_number' => $data['plate_number']],
                array_merge($data, [
                    'id' => (string) Str::uuid(),
                    'user_id' => (string) $driver->id,
                ])
            );
            $vehicles[] = $vehicle;
            $this->command->info("   ✓ Created vehicle: {$vehicle->plate_number} ({$vehicle->type})");
        }

        return $vehicles;
    }

    /**
     * Create random bookings for the next 7 days
     */
    private function createBookings(array $services, array $vehicles): void
    {
        $driver = User::where('email', 'driver@keden.kz')->first();
        $driverVehicles = $vehicles;
        
        // Also create some random users for bookings
        $randomUsers = User::factory()->count(5)->create([
            'role' => UserRole::DRIVER,
        ]);

        $allUsers = collect([$driver])->merge($randomUsers);
        $statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        $now = Carbon::now(config('app.timezone'));

        $bookingCount = 0;
        $targetCount = 50;

        while ($bookingCount < $targetCount) {
            $service = fake()->randomElement($services);
            $location = $service->location;
            $user = fake()->randomElement($allUsers);
            
            // Generate slot time for next 7 days
            $daysAhead = fake()->numberBetween(0, 7);
            $slotTime = $now->copy()->addDays($daysAhead);
            
            // Get location working hours
            $startTime = Carbon::parse($slotTime->format('Y-m-d') . ' ' . $location->start_time, config('app.timezone'));
            $endTime = Carbon::parse($slotTime->format('Y-m-d') . ' ' . $location->end_time, config('app.timezone'));
            
            // Generate random time within working hours
            $randomMinutes = fake()->numberBetween(0, $endTime->diffInMinutes($startTime));
            $slotTime = $startTime->copy()->addMinutes($randomMinutes);
            
            // Align slot time with service duration
            $duration = $service->slot_duration_min;
            $alignedMinutes = floor($slotTime->minute / $duration) * $duration;
            $slotTime->setTime($slotTime->hour, $alignedMinutes, 0);
            
            // Ensure within working hours
            if ($slotTime->lt($startTime)) {
                $slotTime = $startTime->copy();
            }
            if ($slotTime->gte($endTime)) {
                $slotTime = $endTime->copy()->subMinutes($duration);
            }
            
            // Check if slot is already taken (simple check)
            $existing = Booking::where('service_id', $service->id)
                ->where('slot_time', $slotTime->toIso8601String())
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->exists();
            
            if ($existing) {
                continue; // Skip if slot is taken
            }
            
            // Determine vehicle
            $vehicleId = null;
            if ($user->id === $driver->id && !empty($driverVehicles)) {
                $vehicleId = fake()->optional(0.8)->passthrough(fake()->randomElement($driverVehicles)->id);
            } elseif (fake()->boolean(70)) {
                // Random users might have vehicles
                $vehicle = Vehicle::factory()->create(['user_id' => (string) $user->id]);
                $vehicleId = $vehicle->id;
            }
            
            // Determine status and arrived_at
            $status = fake()->randomElement($statuses);
            $arrivedAt = null;
            
            if ($status === 'completed' || $status === 'active') {
                $arrivedAt = $slotTime->copy()->addMinutes(fake()->numberBetween(-10, 5))->toIso8601String();
            }
            
            // Create booking
            Booking::create([
                'id' => (string) Str::uuid(),
                'user_id' => (string) $user->id,
                'location_id' => $location->id,
                'service_id' => $service->id,
                'vehicle_id' => $vehicleId,
                'slot_time' => $slotTime->toIso8601String(),
                'status' => $status,
                'qr_token' => (string) Str::uuid(),
                'arrived_at' => $arrivedAt,
                'created_at' => $now->copy()->subDays(fake()->numberBetween(0, 3))->toIso8601String(),
            ]);
            
            $bookingCount++;
        }

        $this->command->info("   ✓ Created {$bookingCount} bookings");
        $this->command->info('   ✓ Bookings distributed across next 7 days');
        $this->command->info('   ✓ QR tokens generated automatically');
        $this->command->info('   ✓ Slot times aligned with service durations');
    }
}
