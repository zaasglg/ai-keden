<?php

namespace App\Filament\Resources\Locations\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class LocationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('name')
                    ->label('Название')
                    ->columnSpanFull(),
                TextEntry::make('address')
                    ->label('Адрес')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('city')
                    ->label('Город')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('latitude')
                    ->label('Широта')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('longitude')
                    ->label('Долгота')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('start_time')
                    ->label('Время начала работы')
                    ->time('H:i')
                    ->columnSpanFull(),
                TextEntry::make('end_time')
                    ->label('Время окончания работы')
                    ->time('H:i')
                    ->columnSpanFull(),
                TextEntry::make('is_active')
                    ->label('Активна')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state) => $state ? 'Да' : 'Нет')
                    ->columnSpanFull(),
            ]);
    }
}
