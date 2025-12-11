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
        // Add qr_token column (without UNIQUE constraint first, SQLite limitation)
        DB::statement("
            ALTER TABLE bookings 
            ADD COLUMN qr_token TEXT
        ");
        
        // Add arrived_at column
        DB::statement("
            ALTER TABLE bookings 
            ADD COLUMN arrived_at TEXT
        ");
        
        // Create unique index for qr_token
        DB::statement("
            CREATE UNIQUE INDEX IF NOT EXISTS idx_bookings_qr_token ON bookings(qr_token)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop unique index
        DB::statement("DROP INDEX IF EXISTS idx_bookings_qr_token");
        
        // SQLite doesn't support DROP COLUMN easily, so we'll leave the columns
        // In production, you might want to recreate the table
    }
};
