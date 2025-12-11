<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')
                    ->label('Имя'),
                TextEntry::make('email')
                    ->label('Email'),
                TextEntry::make('phone')
                    ->label('Телефон')
                    ->placeholder('-'),
                TextEntry::make('role')
                    ->label('Роль')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'admin' => 'danger',
                        'inspector' => 'warning',
                        'driver' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'admin' => 'Администратор',
                        'inspector' => 'Проверяющий',
                        'driver' => 'Водитель',
                        default => $state,
                    }),
                TextEntry::make('email_verified_at')
                    ->label('Email подтвержден')
                    ->dateTime('d.m.Y H:i')
                    ->timezone('Asia/Almaty')
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->timezone('Asia/Almaty')
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->label('Обновлен')
                    ->dateTime('d.m.Y H:i')
                    ->timezone('Asia/Almaty')
                    ->placeholder('-'),
            ]);
    }
}
