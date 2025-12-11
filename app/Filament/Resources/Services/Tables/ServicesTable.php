<?php

namespace App\Filament\Resources\Services\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_ru')
                    ->label('Название (RU)')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_kz')
                    ->label('Название (KZ)')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('price')
                    ->label('Цена')
                    ->money('KZT', divideBy: 100)
                    ->formatStateUsing(fn ($state) => $state == 0 ? 'Бесплатно' : number_format($state / 100, 2) . ' ₸')
                    ->sortable(),
                TextColumn::make('slot_duration_min')
                    ->label('Длительность (мин)')
                    ->numeric()
                    ->suffix(' мин')
                    ->sortable(),
                TextColumn::make('location.name')
                    ->label('Локация')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
