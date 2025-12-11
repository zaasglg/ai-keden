<?php

namespace App\Filament\Resources\Bookings\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('user.name')
                    ->label('Пользователь')
                    ->columnSpanFull(),
                TextEntry::make('location.name')
                    ->label('Локация')
                    ->columnSpanFull(),
                TextEntry::make('service.name_ru')
                    ->label('Услуга')
                    ->columnSpanFull(),
                TextEntry::make('vehicle.plate_number')
                    ->label('Транспортное средство')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('slot_time')
                    ->label('Время слота')
                    ->dateTime('d.m.Y H:i')
                    ->timezone('Asia/Almaty')
                    ->columnSpanFull(),
                TextEntry::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'pending' => 'warning',
                        'cancelled' => 'danger',
                        'completed' => 'info',
                        'active' => 'primary',
                        'no_show' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Ожидает',
                        'confirmed' => 'Подтверждено',
                        'active' => 'Активно',
                        'completed' => 'Завершено',
                        'cancelled' => 'Отменено',
                        'no_show' => 'Не явился',
                        default => $state,
                    })
                    ->columnSpanFull(),
                TextEntry::make('qr_token')
                    ->label('QR Токен')
                    ->copyable()
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->label('Создано')
                    ->dateTime('d.m.Y H:i')
                    ->timezone('Asia/Almaty')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('arrived_at')
                    ->label('Время прибытия')
                    ->dateTime('d.m.Y H:i')
                    ->timezone('Asia/Almaty')
                    ->placeholder('-')
                    ->columnSpanFull(),
            ]);
    }
}
