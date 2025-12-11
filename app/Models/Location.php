<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "Location",
    type: "object",
    description: "Модель локации (пограничный пост, СЦ, филиал)",
    properties: [
        new OA\Property(property: "id", type: "string", description: "Уникальный идентификатор локации", example: "550e8400-e29b-41d4-a716-446655440000"),
        new OA\Property(property: "name", type: "string", description: "Название локации", example: "КПП Алматы"),
        new OA\Property(property: "address", type: "string", nullable: true, description: "Адрес", example: "ул. Абая, 150"),
        new OA\Property(property: "city", type: "string", nullable: true, description: "Город", example: "Алматы"),
        new OA\Property(property: "latitude", type: "number", format: "float", nullable: true, description: "Широта", example: 43.2220),
        new OA\Property(property: "longitude", type: "number", format: "float", nullable: true, description: "Долгота", example: 76.8512),
        new OA\Property(property: "start_time", type: "string", description: "Время начала работы", example: "09:00"),
        new OA\Property(property: "end_time", type: "string", description: "Время окончания работы", example: "18:00"),
        new OA\Property(property: "is_active", type: "boolean", description: "Активна ли локация", example: true),
    ]
)]
class Location extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'name',
        'address',
        'city',
        'latitude',
        'longitude',
        'start_time',
        'end_time',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_active' => 'boolean',
    ];

    /**
     * Get the services for this location.
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /**
     * Get the bookings for this location.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
