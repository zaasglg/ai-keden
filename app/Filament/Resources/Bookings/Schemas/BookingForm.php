<?php

namespace App\Filament\Resources\Bookings\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Пользователь')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('location_id')
                    ->label('Локация')
                    ->relationship('location', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn ($state, callable $set) => $set('service_id', null)),
                Select::make('service_id')
                    ->label('Услуга')
                    ->relationship(
                        'service',
                        'name_ru',
                        fn ($query, $get) => $query->where('location_id', $get('location_id'))
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('vehicle_id')
                    ->label('Транспортное средство')
                    ->relationship('vehicle', 'plate_number')
                    ->searchable()
                    ->preload(),
                DateTimePicker::make('slot_time')
                    ->label('Время слота')
                    ->required()
                    ->timezone('Asia/Almaty')
                    ->displayFormat('d.m.Y H:i')
                    ->native(false),
                Select::make('status')
                    ->label('Статус')
                    ->options([
                        'pending' => 'Ожидает',
                        'confirmed' => 'Подтверждено',
                        'active' => 'Активно',
                        'completed' => 'Завершено',
                        'cancelled' => 'Отменено',
                        'no_show' => 'Не явился',
                    ])
                    ->required()
                    ->default('pending'),
                DateTimePicker::make('arrived_at')
                    ->label('Время прибытия')
                    ->timezone('Asia/Almaty')
                    ->displayFormat('d.m.Y H:i')
                    ->native(false),
            ]);
    }
}
