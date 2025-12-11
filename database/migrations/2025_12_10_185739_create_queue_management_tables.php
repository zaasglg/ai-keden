<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. locations table (Border posts, SC centers, or Branches)
        DB::statement("
            CREATE TABLE IF NOT EXISTS locations (
                id TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                address TEXT,
                city TEXT,
                latitude REAL,
                longitude REAL,
                start_time TEXT NOT NULL DEFAULT '09:00',
                end_time TEXT NOT NULL DEFAULT '18:00',
                is_active INTEGER DEFAULT 1 CHECK(is_active IN (0, 1))
            )
        ");

        // 2. services table (What the user is booking)
        DB::statement("
            CREATE TABLE IF NOT EXISTS services (
                id TEXT PRIMARY KEY,
                location_id TEXT NOT NULL,
                name_kz TEXT NOT NULL,
                name_ru TEXT NOT NULL,
                price INTEGER DEFAULT 0,
                slot_duration_min INTEGER NOT NULL CHECK(slot_duration_min > 0),
                FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
            )
        ");

        // 3. vehicles table (E-navbat style)
        DB::statement("
            CREATE TABLE IF NOT EXISTS vehicles (
                id TEXT PRIMARY KEY,
                user_id TEXT NOT NULL,
                plate_number TEXT NOT NULL,
                country TEXT NOT NULL,
                type TEXT NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");

        // 4. bookings table (The main queue table)
        DB::statement("
            CREATE TABLE IF NOT EXISTS bookings (
                id TEXT PRIMARY KEY,
                user_id TEXT NOT NULL,
                location_id TEXT NOT NULL,
                service_id TEXT NOT NULL,
                vehicle_id TEXT,
                slot_time TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending', 'confirmed', 'completed', 'cancelled')),
                created_at TEXT DEFAULT (datetime('now')),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE,
                FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
                FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL
            )
        ");

        // Indexes for performance
        DB::statement('CREATE INDEX IF NOT EXISTS idx_bookings_user_id ON bookings(user_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_bookings_location_id ON bookings(location_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_bookings_service_id ON bookings(service_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_bookings_status ON bookings(status)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_bookings_slot_time ON bookings(slot_time)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_vehicles_user_id ON vehicles(user_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_vehicles_plate_number ON vehicles(plate_number)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_services_location_id ON services(location_id)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes first
        DB::statement('DROP INDEX IF EXISTS idx_services_location_id');
        DB::statement('DROP INDEX IF EXISTS idx_vehicles_plate_number');
        DB::statement('DROP INDEX IF EXISTS idx_vehicles_user_id');
        DB::statement('DROP INDEX IF EXISTS idx_bookings_slot_time');
        DB::statement('DROP INDEX IF EXISTS idx_bookings_status');
        DB::statement('DROP INDEX IF EXISTS idx_bookings_service_id');
        DB::statement('DROP INDEX IF EXISTS idx_bookings_location_id');
        DB::statement('DROP INDEX IF EXISTS idx_bookings_user_id');

        // Drop tables in reverse order (respecting foreign key constraints)
        DB::statement('DROP TABLE IF EXISTS bookings');
        DB::statement('DROP TABLE IF EXISTS vehicles');
        DB::statement('DROP TABLE IF EXISTS services');
        DB::statement('DROP TABLE IF EXISTS locations');
    }
};
