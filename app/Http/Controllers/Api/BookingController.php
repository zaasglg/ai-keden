<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class BookingController extends Controller
{
    /**
     * Получить список моих бронирований
     * 
     * Возвращает все бронирования текущего пользователя с возможностью фильтрации
     * по статусу и дате.
     */
    #[OA\Get(
        path: "/my-bookings",
        summary: "Получить список моих бронирований",
        description: "Возвращает все бронирования текущего пользователя. Можно фильтровать по статусу и дате.",
        tags: ["Bookings"],
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "status",
                in: "query",
                required: false,
                description: "Фильтр по статусу",
                schema: new OA\Schema(
                    type: "string",
                    enum: ["pending", "confirmed", "active", "completed", "cancelled", "no_show"]
                ),
                example: "pending"
            ),
            new OA\Parameter(
                name: "date_from",
                in: "query",
                required: false,
                description: "Фильтр: дата начала (Y-m-d)",
                schema: new OA\Schema(type: "string", format: "date"),
                example: "2024-12-01"
            ),
            new OA\Parameter(
                name: "date_to",
                in: "query",
                required: false,
                description: "Фильтр: дата окончания (Y-m-d)",
                schema: new OA\Schema(type: "string", format: "date"),
                example: "2024-12-31"
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Список бронирований пользователя",
                content: new OA\JsonContent(
                    type: "array",
                    items: new OA\Items(ref: "#/components/schemas/Booking")
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован"),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $user = request()->user();
        
        $query = Booking::where('user_id', (string) $user->id)
            ->with(['service', 'location', 'vehicle', 'user'])
            ->orderBy('slot_time', 'desc');

        // Фильтр по статусу
        if (request()->has('status')) {
            $query->where('status', request('status'));
        }

        // Фильтр по дате начала
        if (request()->has('date_from')) {
            $dateFrom = Carbon::parse(request('date_from'))->setTimezone(config('app.timezone'));
            $query->where('slot_time', '>=', $dateFrom->toIso8601String());
        }

        // Фильтр по дате окончания
        if (request()->has('date_to')) {
            $dateTo = Carbon::parse(request('date_to'))->setTimezone(config('app.timezone'))->endOfDay();
            $query->where('slot_time', '<=', $dateTo->toIso8601String());
        }

        $bookings = $query->get();

        return BookingResource::collection($bookings);
    }

    /**
     * Создать новое бронирование
     * 
     * Создает бронирование с защитой от конфликтов через транзакцию и блокировку.
     * Если слот уже занят, возвращает ошибку 409 Conflict.
     */
    #[OA\Post(
        path: "/bookings",
        summary: "Создать бронирование",
        description: "Создает новое бронирование для указанной услуги и времени. Требует аутентификации.",
        tags: ["Bookings"],
        security: [["sanctum" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            description: "Данные для создания бронирования",
            content: new OA\MediaType(
                mediaType: "application/json",
                schema: new OA\Schema(
                    required: ["service_id", "slot_time"],
                    properties: [
                        new OA\Property(
                            property: "location_id",
                            type: "string",
                            nullable: true,
                            description: "ID локации (опционально, автоматически определяется из услуги, но можно указать явно для валидации)",
                            example: "550e8400-e29b-41d4-a716-446655440000"
                        ),
                        new OA\Property(
                            property: "service_id",
                            type: "string",
                            description: "ID услуги",
                            example: "550e8400-e29b-41d4-a716-446655440001"
                        ),
                        new OA\Property(
                            property: "vehicle_id",
                            type: "string",
                            nullable: true,
                            description: "ID транспортного средства (опционально, если пользователь без ТС)",
                            example: "550e8400-e29b-41d4-a716-446655440002"
                        ),
                        new OA\Property(
                            property: "slot_time",
                            type: "string",
                            format: "date-time",
                            description: "Время слота в формате ISO 8601 (например: 2024-12-15T10:00:00+05:00)",
                            example: "2024-12-15T10:00:00+05:00"
                        ),
                    ]
                ),
                example: [
                    "location_id" => "550e8400-e29b-41d4-a716-446655440000",
                    "service_id" => "550e8400-e29b-41d4-a716-446655440001",
                    "vehicle_id" => "550e8400-e29b-41d4-a716-446655440002",
                    "slot_time" => "2024-12-15T10:00:00+05:00"
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Бронирование успешно создано",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/Booking"
                )
            ),
            new OA\Response(
                response: 404,
                description: "Услуга или ТС не найдены",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Service not found")
                    ]
                )
            ),
            new OA\Response(
                response: 409,
                description: "Слот уже занят",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "This time slot is already booked. Please choose another time.")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован"),
            new OA\Response(response: 422, description: "Ошибка валидации"),
        ]
    )]
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $user = $request->user();
        $service = Service::findOrFail($request->service_id);

        // Parse slot_time
        $slotTime = Carbon::parse($request->slot_time)->setTimezone(config('app.timezone'));

        // Validate vehicle belongs to user if provided
        if ($request->vehicle_id) {
            $vehicle = $user->vehicles()->find($request->vehicle_id);
            if (!$vehicle) {
                return response()->json([
                    'message' => 'Vehicle not found or does not belong to you',
                ], 404);
            }
        }

        try {
            $booking = DB::transaction(function () use ($user, $service, $slotTime, $request) {
                // Lock and check for existing booking
                // Use raw query for SQLite compatibility with lockForUpdate
                $slotTimeString = $slotTime->toIso8601String();
                // Check for existing bookings that are not cancelled or no_show
                $existingBooking = Booking::where('service_id', $service->id)
                    ->where('slot_time', $slotTimeString)
                    ->whereNotIn('status', ['cancelled', 'no_show'])
                    ->lockForUpdate()
                    ->first();

                if ($existingBooking) {
                    throw new \Exception('Slot is already booked', 409);
                }

                // Use location_id from request if provided, otherwise use service's location_id
                $locationId = $request->location_id ?? $service->location_id;

                // Create the booking
                $booking = Booking::create([
                    'id' => (string) Str::uuid(),
                    'user_id' => (string) $user->id, // Convert to string for TEXT column
                    'location_id' => $locationId,
                    'service_id' => $service->id,
                    'vehicle_id' => $request->vehicle_id,
                    'slot_time' => $slotTime->toIso8601String(),
                    'status' => 'pending',
                    'created_at' => Carbon::now(config('app.timezone'))->toIso8601String(),
                ]);

                return $booking;
            });

            return (new BookingResource($booking->load(['service', 'location', 'vehicle'])))
                ->response()
                ->setStatusCode(201);
        } catch (\Exception $e) {
            if ($e->getCode() === 409) {
                return response()->json([
                    'message' => 'This time slot is already booked. Please choose another time.',
                ], 409);
            }

            return response()->json([
                'message' => 'Failed to create booking',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Отменить бронирование
     * 
     * Позволяет пользователю отменить свое бронирование, если:
     * - Бронирование принадлежит пользователю
     * - Статус 'pending' или 'confirmed'
     * - До времени слота осталось более 1 часа
     */
    #[OA\Post(
        path: "/bookings/{id}/cancel",
        summary: "Отменить бронирование",
        description: "Отменяет бронирование пользователя. Можно отменить только если до времени слота осталось более 1 часа.",
        tags: ["Bookings"],
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "ID бронирования",
                schema: new OA\Schema(type: "string"),
                example: "550e8400-e29b-41d4-a716-446655440003"
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Бронирование успешно отменено",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/Booking"
                )
            ),
            new OA\Response(
                response: 400,
                description: "Слишком поздно для отмены (менее 1 часа до времени слота)",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Too late to cancel. Cancellation must be at least 1 hour before the slot time.")
                    ]
                )
            ),
            new OA\Response(response: 403, description: "Нет доступа к этому бронированию"),
            new OA\Response(response: 404, description: "Бронирование не найдено"),
            new OA\Response(response: 401, description: "Не авторизован"),
        ]
    )]
    public function cancel(string $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $user = request()->user();

        // Authorization check: booking must belong to the current user
        if ($booking->user_id !== (string) $user->id) {
            return response()->json([
                'message' => 'У вас нет доступа к этому бронированию',
            ], 403);
        }

        // Check if booking can be cancelled (status must be pending or confirmed)
        if (!in_array($booking->status, ['pending', 'confirmed'])) {
            return response()->json([
                'message' => 'This booking cannot be cancelled. Current status: ' . $booking->status,
            ], 400);
        }

        // Check if slot_time is more than 1 hour away
        $slotTime = Carbon::parse($booking->slot_time)->setTimezone(config('app.timezone'));
        $now = Carbon::now(config('app.timezone'));
        $hoursUntilSlot = $now->diffInHours($slotTime, false);

        if ($hoursUntilSlot < 1) {
            return response()->json([
                'message' => 'Too late to cancel. Cancellation must be at least 1 hour before the slot time.',
            ], 400);
        }

        // Update status to cancelled
        $booking->update([
            'status' => 'cancelled',
        ]);

        return (new BookingResource($booking->load(['service', 'location', 'vehicle', 'user'])))
            ->response();
    }
}
