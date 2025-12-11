<?php

namespace App\Filament\Resources\Services\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ServiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('location.name')
                    ->label('Локация')
                    ->columnSpanFull(),
                TextEntry::make('name_kz')
                    ->label('Название на казахском')
                    ->columnSpanFull(),
                TextEntry::make('name_ru')
                    ->label('Название на русском')
                    ->columnSpanFull(),
                TextEntry::make('price')
                    ->label('Цена')
                    ->money('KZT', divideBy: 100)
                    ->formatStateUsing(fn ($state) => $state == 0 ? 'Бесплатно' : number_format($state / 100, 2) . ' ₸')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('slot_duration_min')
                    ->label('Длительность слота (минуты)')
                    ->suffix(' мин')
                    ->columnSpanFull(),
            ]);
    }
}
