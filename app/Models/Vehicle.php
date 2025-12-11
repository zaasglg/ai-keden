<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "Vehicle",
    type: "object",
    description: "Модель транспортного средства",
    properties: [
        new OA\Property(property: "id", type: "string", description: "Уникальный идентификатор ТС", example: "550e8400-e29b-41d4-a716-446655440002"),
        new OA\Property(property: "user_id", type: "string", description: "ID владельца", example: "1"),
        new OA\Property(property: "plate_number", type: "string", description: "Государственный номер", example: "01 KZ 777 AAA"),
        new OA\Property(property: "country", type: "string", description: "Код страны (2 символа)", example: "KZ"),
        new OA\Property(property: "type", type: "string", enum: ["car", "truck", "bus", "motorcycle"], description: "Тип ТС", example: "car"),
    ]
)]
class Vehicle extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'user_id',
        'plate_number',
        'country',
        'type',
    ];

    /**
     * Get the user that owns this vehicle.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the bookings for this vehicle.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
