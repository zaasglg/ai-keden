<?php

namespace App\Filament\Resources\Bookings\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slot_time')
                    ->label('Время слота')
                    ->dateTime('d.m.Y H:i', 'Asia/Almaty')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('user.phone')
                    ->label('Телефон пользователя')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vehicle.plate_number')
                    ->label('Номер ТС')
                    ->searchable()
                    ->default('—'),
                TextColumn::make('status')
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
                    }),
                TextColumn::make('qr_token')
                    ->label('QR Токен')
                    ->copyable()
                    ->copyMessage('QR токен скопирован')
                    ->searchable(),
                TextColumn::make('service.name_ru')
                    ->label('Услуга')
                    ->searchable(),
                TextColumn::make('location.name')
                    ->label('Локация')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'pending' => 'Ожидает',
                        'confirmed' => 'Подтверждено',
                        'active' => 'Активно',
                        'completed' => 'Завершено',
                        'cancelled' => 'Отменено',
                        'no_show' => 'Не явился',
                    ]),
                SelectFilter::make('location_id')
                    ->label('Локация')
                    ->relationship('location', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('slot_time')
                    ->label('Дата')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('date_from')
                            ->label('С даты'),
                        \Filament\Forms\Components\DatePicker::make('date_to')
                            ->label('По дату'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->where('slot_time', 'LIKE', $date . '%'),
                            )
                            ->when(
                                $data['date_to'] ?? null,
                                fn (Builder $query, $date): Builder => $query->where('slot_time', 'LIKE', $date . '%'),
                            );
                    }),
            ])
            ->defaultSort('slot_time', 'desc')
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
