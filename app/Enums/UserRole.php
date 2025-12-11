<?php

namespace App\Enums;

enum UserRole: string
{
    case DRIVER = 'driver';
    case ADMIN = 'admin';
    case INSPECTOR = 'inspector';

    /**
     * Получить описание роли
     */
    public function label(): string
    {
        return match($this) {
            self::DRIVER => 'Водитель',
            self::ADMIN => 'Админ',
            self::INSPECTOR => 'Проверяющий на КПП',
        };
    }

    /**
     * Получить все доступные роли
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

