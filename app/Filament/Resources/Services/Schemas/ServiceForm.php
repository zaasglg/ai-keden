<?php

namespace App\Filament\Resources\Services\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('location_id')
                    ->label('Локация')
                    ->relationship('location', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('name_kz')
                    ->label('Название на казахском')
                    ->required()
                    ->maxLength(255),
                TextInput::make('name_ru')
                    ->label('Название на русском')
                    ->required()
                    ->maxLength(255),
                TextInput::make('price')
                    ->label('Цена (в тиын)')
                    ->numeric()
                    ->default(0)
                    ->helperText('0 = бесплатно. 5000 тиын = 50 тенге')
                    ->required(),
                TextInput::make('slot_duration_min')
                    ->label('Длительность слота (минуты)')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->default(30)
                    ->suffix('мин'),
            ]);
    }
}
