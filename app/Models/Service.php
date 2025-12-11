<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "Service",
    type: "object",
    description: "Модель услуги",
    properties: [
        new OA\Property(property: "id", type: "string", description: "Уникальный идентификатор услуги", example: "550e8400-e29b-41d4-a716-446655440001"),
        new OA\Property(property: "location_id", type: "string", description: "ID локации", example: "550e8400-e29b-41d4-a716-446655440000"),
        new OA\Property(property: "name_kz", type: "string", description: "Название на казахском", example: "Кедендік бақылау"),
        new OA\Property(property: "name_ru", type: "string", description: "Название на русском", example: "Таможенный контроль"),
        new OA\Property(property: "price", type: "integer", description: "Цена в тиын (0 если бесплатно)", example: 0),
        new OA\Property(property: "slot_duration_min", type: "integer", description: "Длительность слота в минутах", example: 30),
    ]
)]
class Service extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'location_id',
        'name_kz',
        'name_ru',
        'price',
        'slot_duration_min',
    ];

    protected $casts = [
        'price' => 'integer',
        'slot_duration_min' => 'integer',
    ];

    /**
     * Get the location that owns this service.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Get the bookings for this service.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
