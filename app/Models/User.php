<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "User",
    type: "object",
    description: "Модель пользователя системы",
    properties: [
        new OA\Property(
            property: "id",
            type: "integer",
            description: "Уникальный идентификатор пользователя",
            example: 1
        ),
        new OA\Property(
            property: "name",
            type: "string",
            description: "Полное имя пользователя",
            example: "Иван Иванов"
        ),
        new OA\Property(
            property: "email",
            type: "string",
            nullable: true,
            description: "Email адрес пользователя (опционально)",
            example: "user@example.com"
        ),
        new OA\Property(
            property: "phone",
            type: "string",
            description: "Номер телефона пользователя (уникальный)",
            example: "+77001234567"
        ),
        new OA\Property(
            property: "role",
            type: "string",
            enum: ["driver", "admin", "inspector"],
            description: "Роль пользователя: driver (водитель), admin (админ), inspector (проверяющий на КПП)",
            example: "driver"
        ),
        new OA\Property(
            property: "created_at",
            type: "string",
            format: "date-time",
            description: "Дата и время создания записи",
            example: "2024-01-01T00:00:00.000000Z"
        ),
        new OA\Property(
            property: "updated_at",
            type: "string",
            format: "date-time",
            description: "Дата и время последнего обновления записи",
            example: "2024-01-01T00:00:00.000000Z"
        )
    ]
)]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Get the vehicles for the user.
     */
    public function vehicles()
    {
        return $this->hasMany(\App\Models\Vehicle::class);
    }

    /**
     * Get the bookings for the user.
     */
    public function bookings()
    {
        return $this->hasMany(\App\Models\Booking::class);
    }

    /**
     * Determine if the user can access the Filament admin panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Only admin and inspector roles can access the panel
        return in_array($this->role->value, ['admin', 'inspector']);
    }
}
