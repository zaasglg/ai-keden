<?php

namespace App\Filament\Widgets;

use App\Models\Booking;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $today = Carbon::today('Asia/Almaty');
        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();

        // Total bookings today
        $bookingsToday = Booking::whereBetween('slot_time', [
            $todayStart->toIso8601String(),
            $todayEnd->toIso8601String()
        ])->count();

        // Active queues (bookings with status: pending, confirmed, active)
        $activeQueues = Booking::whereIn('status', ['pending', 'confirmed', 'active'])
            ->where('slot_time', '>=', Carbon::now('Asia/Almaty')->toIso8601String())
            ->count();

        // Revenue (sum of completed bookings' service prices)
        // Use whereHas for SQLite compatibility
        $revenue = Booking::where('status', 'completed')
            ->where('slot_time', '>=', $todayStart->toIso8601String())
            ->with('service')
            ->get()
            ->sum(fn ($booking) => $booking->service->price ?? 0);

        // Convert from tiyn to KZT
        $revenueKZT = $revenue / 100;

        return [
            Stat::make('Бронирований сегодня', $bookingsToday)
                ->description('Всего бронирований на сегодня')
                ->descriptionIcon('heroicon-m-calendar')
                ->color('primary'),
            Stat::make('Активные очереди', $activeQueues)
                ->description('Ожидающие обработки')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
            Stat::make('Выручка', number_format($revenueKZT, 2) . ' ₸')
                ->description('За сегодня')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success'),
        ];
    }
}

