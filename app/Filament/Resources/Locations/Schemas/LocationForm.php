<?php

namespace App\Filament\Resources\Locations\Schemas;

use Dotswan\MapPicker\Fields\Map;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Основная информация')
                    ->schema([
                        TextInput::make('name')
                            ->label('Название')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('address')
                            ->label('Адрес')
                            ->rows(2),
                        TextInput::make('city')
                            ->label('Город')
                            ->maxLength(255),
                        TextInput::make('start_time')
                            ->label('Время начала работы')
                            ->required()
                            ->default('09:00')
                            ->placeholder('09:00')
                            ->helperText('Формат: HH:mm'),
                        TextInput::make('end_time')
                            ->label('Время окончания работы')
                            ->required()
                            ->default('18:00')
                            ->placeholder('18:00')
                            ->helperText('Формат: HH:mm'),
                        Toggle::make('is_active')
                            ->label('Активна')
                            ->default(true),
                    ])
                    ->columns(2),
                Section::make('Координаты')
                    ->schema([
                        Map::make('location')
                            ->label('Выберите местоположение на карте')
                            ->defaultLocation(latitude: 43.2220, longitude: 76.8512) // Алматы
                            ->zoom(10)
                            ->minZoom(5)
                            ->maxZoom(18)
                            ->draggable(true)
                            ->clickable(true) // Клик для перемещения маркера
                            ->showMarker(true)
                            ->showFullscreenControl(true)
                            ->showZoomControl(true)
                            ->tilesUrl("https://tile.openstreetmap.org/{z}/{x}/{y}.png")
                            ->detectRetina(true)
                            ->afterStateUpdated(function (callable $set, ?array $state): void {
                                if ($state && isset($state['lat']) && isset($state['lng'])) {
                                    $set('latitude', $state['lat']);
                                    $set('longitude', $state['lng']);
                                }
                            })
                            ->afterStateHydrated(function ($state, $record, callable $set): void {
                                if ($record && $record->latitude && $record->longitude) {
                                    $set('location', [
                                        'lat' => $record->latitude,
                                        'lng' => $record->longitude,
                                    ]);
                                }
                            })
                            ->columnSpanFull(),
                        TextInput::make('latitude')
                            ->label('Широта')
                            ->numeric()
                            ->step(0.000001)
                            ->prefixIcon('heroicon-m-map-pin')
                            ->readOnly(),
                        TextInput::make('longitude')
                            ->label('Долгота')
                            ->numeric()
                            ->step(0.000001)
                            ->prefixIcon('heroicon-m-map-pin')
                            ->readOnly(),
                    ])
                    ->columns(2),
            ]);
    }
}
