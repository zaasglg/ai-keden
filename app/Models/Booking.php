<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "Booking",
    type: "object",
    description: "Модель бронирования",
    properties: [
        new OA\Property(property: "id", type: "string", description: "Уникальный идентификатор бронирования", example: "550e8400-e29b-41d4-a716-446655440003"),
        new OA\Property(property: "user_id", type: "string", description: "ID пользователя", example: "1"),
        new OA\Property(property: "location_id", type: "string", description: "ID локации", example: "550e8400-e29b-41d4-a716-446655440000"),
        new OA\Property(property: "service_id", type: "string", description: "ID услуги", example: "550e8400-e29b-41d4-a716-446655440001"),
        new OA\Property(property: "vehicle_id", type: "string", nullable: true, description: "ID ТС (опционально)", example: "550e8400-e29b-41d4-a716-446655440002"),
        new OA\Property(property: "slot_time", type: "string", format: "date-time", description: "Время слота (ISO 8601)", example: "2024-12-15T10:00:00+05:00"),
        new OA\Property(property: "status", type: "string", enum: ["pending", "confirmed", "active", "completed", "cancelled", "no_show"], description: "Статус бронирования", example: "pending"),
        new OA\Property(property: "qr_token", type: "string", description: "QR токен для сканирования", example: "550e8400-e29b-41d4-a716-446655440004"),
        new OA\Property(property: "arrived_at", type: "string", format: "date-time", nullable: true, description: "Время прибытия", example: "2024-12-15T10:00:00+05:00"),
        new OA\Property(property: "created_at", type: "string", format: "date-time", description: "Дата создания", example: "2024-12-10T14:30:00+05:00"),
    ]
)]
class Booking extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'user_id',
        'location_id',
        'service_id',
        'vehicle_id',
        'slot_time',
        'status',
        'qr_token',
        'arrived_at',
        'created_at',
    ];

    protected $casts = [
        'slot_time' => 'datetime',
        'arrived_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * Boot the model.
     */
    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            // Generate unique QR token if not set
            if (empty($booking->qr_token)) {
                do {
                    $booking->qr_token = (string) \Illuminate\Support\Str::uuid();
                } while (static::where('qr_token', $booking->qr_token)->exists());
            }
        });
    }

    /**
     * Get the user that owns this booking.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the location for this booking.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Get the service for this booking.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get the vehicle for this booking.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
