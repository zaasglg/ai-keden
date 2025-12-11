<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckAvailabilityRequest;
use App\Models\Booking;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class SlotController extends Controller
{
    /**
     * Получить доступные временные слоты для услуги на указанную дату
     * 
     * Генерирует список доступных временных слотов на основе рабочего времени локации
     * и длительности слота услуги. Исключает уже забронированные слоты.
     */
    #[OA\Get(
        path: "/slots/availability",
        summary: "Проверка доступности слотов",
        description: "Возвращает список доступных временных слотов для указанной услуги на указанную дату",
        tags: ["Slots"],
        parameters: [
            new OA\Parameter(
                name: "service_id",
                in: "query",
                required: true,
                description: "ID услуги",
                schema: new OA\Schema(type: "string"),
                example: "550e8400-e29b-41d4-a716-446655440001"
            ),
            new OA\Parameter(
                name: "date",
                in: "query",
                required: true,
                description: "Дата в формате Y-m-d",
                schema: new OA\Schema(type: "string", format: "date"),
                example: "2024-12-15"
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Список доступных слотов",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "service_id", type: "string", example: "550e8400-e29b-41d4-a716-446655440001"),
                        new OA\Property(property: "date", type: "string", format: "date", example: "2024-12-15"),
                        new OA\Property(
                            property: "available_slots",
                            type: "array",
                            items: new OA\Items(type: "string"),
                            description: "Массив доступных слотов в формате HH:mm",
                            example: ["09:00", "09:30", "10:00", "10:30", "11:00"]
                        ),
                        new OA\Property(property: "total_slots", type: "integer", description: "Общее количество слотов", example: 18),
                        new OA\Property(property: "booked_slots", type: "integer", description: "Количество забронированных слотов", example: 3),
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Услуга или локация не найдены"),
            new OA\Response(response: 422, description: "Ошибка валидации"),
        ]
    )]
    public function availability(CheckAvailabilityRequest $request): JsonResponse
    {
        $service = Service::with('location')->findOrFail($request->service_id);
        $location = $service->location;

        if (!$location) {
            return response()->json([
                'message' => 'Location not found for this service',
            ], 404);
        }

        // Parse the date
        $date = Carbon::parse($request->date)->setTimezone(config('app.timezone'));
        
        // Get location working hours
        $startTime = Carbon::parse($date->format('Y-m-d') . ' ' . $location->start_time)
            ->setTimezone(config('app.timezone'));
        $endTime = Carbon::parse($date->format('Y-m-d') . ' ' . $location->end_time)
            ->setTimezone(config('app.timezone'));

        // Generate all possible slots
        $allSlots = [];
        $currentSlot = $startTime->copy();
        $slotDuration = $service->slot_duration_min;

        while ($currentSlot->lt($endTime)) {
            $allSlots[] = $currentSlot->format('H:i');
            $currentSlot->addMinutes($slotDuration);
        }

        // Get existing bookings for this service and date
        // SQLite stores datetime as TEXT, so we use LIKE for date matching
        $dateString = $date->format('Y-m-d');
        // Exclude cancelled and no_show bookings from available slots
        $existingBookings = Booking::where('service_id', $service->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('slot_time', 'LIKE', $dateString . '%')
            ->pluck('slot_time')
            ->map(function ($slotTime) {
                return Carbon::parse($slotTime)->setTimezone(config('app.timezone'))->format('H:i');
            })
            ->toArray();

        // Filter out booked slots
        $availableSlots = array_values(array_diff($allSlots, $existingBookings));

        return response()->json([
            'service_id' => $service->id,
            'date' => $date->format('Y-m-d'),
            'available_slots' => $availableSlots,
            'total_slots' => count($allSlots),
            'booked_slots' => count($existingBookings),
        ]);
    }
}
