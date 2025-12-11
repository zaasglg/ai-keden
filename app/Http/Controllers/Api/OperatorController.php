<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class OperatorController extends Controller
{
    /**
     * Сканировать QR код и получить информацию о бронировании
     * 
     * Находит бронирование по QR токену и возвращает полную информацию,
     * включая данные пользователя, ТС и услуги.
     */
    #[OA\Get(
        path: "/operator/scan",
        summary: "Сканировать QR код",
        description: "Находит бронирование по QR токену и возвращает полную информацию. Доступно только для операторов и админов.",
        tags: ["Operator"],
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "token",
                in: "query",
                required: true,
                description: "QR токен бронирования",
                schema: new OA\Schema(type: "string"),
                example: "550e8400-e29b-41d4-a716-446655440004"
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Информация о бронировании",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/Booking"
                )
            ),
            new OA\Response(response: 404, description: "Бронирование не найдено"),
            new OA\Response(response: 401, description: "Не авторизован"),
            new OA\Response(response: 403, description: "Доступ запрещен (требуется роль оператора или админа)"),
        ]
    )]
    public function scan(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $booking = Booking::where('qr_token', $request->token)
            ->with(['user', 'service', 'location', 'vehicle'])
            ->first();

        if (!$booking) {
            return response()->json([
                'message' => 'Booking not found',
            ], 404);
        }

        return (new BookingResource($booking))->response();
    }

    /**
     * Обработать бронирование (изменить статус)
     * 
     * Позволяет оператору изменить статус бронирования:
     * - check_in: пользователь прибыл (статус -> active, записывается arrived_at)
     * - complete: услуга выполнена (статус -> completed)
     * - no_show: пользователь не явился (статус -> no_show)
     */
    #[OA\Post(
        path: "/operator/process/{id}",
        summary: "Обработать бронирование",
        description: "Изменяет статус бронирования. Доступно только для операторов и админов.",
        tags: ["Operator"],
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
        requestBody: new OA\RequestBody(
            required: true,
            description: "Действие для обработки бронирования",
            content: new OA\MediaType(
                mediaType: "application/json",
                schema: new OA\Schema(
                    required: ["action"],
                    properties: [
                        new OA\Property(
                            property: "action",
                            type: "string",
                            enum: ["check_in", "complete", "no_show"],
                            description: "Действие: check_in (прибытие), complete (завершено), no_show (не явился)",
                            example: "check_in"
                        ),
                    ]
                ),
                example: [
                    "action" => "check_in"
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Бронирование успешно обработано",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/Booking"
                )
            ),
            new OA\Response(response: 404, description: "Бронирование не найдено"),
            new OA\Response(response: 422, description: "Ошибка валидации"),
            new OA\Response(response: 401, description: "Не авторизован"),
            new OA\Response(response: 403, description: "Доступ запрещен"),
        ]
    )]
    public function process(string $id, Request $request): JsonResponse
    {
        $request->validate([
            'action' => ['required', 'string', Rule::in(['check_in', 'complete', 'no_show'])],
        ]);

        $booking = Booking::with(['user', 'service', 'location', 'vehicle'])
            ->findOrFail($id);

        $action = $request->action;
        $updateData = [];

        switch ($action) {
            case 'check_in':
                $updateData = [
                    'status' => 'active',
                    'arrived_at' => Carbon::now(config('app.timezone'))->toIso8601String(),
                ];
                break;

            case 'complete':
                $updateData = [
                    'status' => 'completed',
                ];
                break;

            case 'no_show':
                $updateData = [
                    'status' => 'no_show',
                ];
                break;
        }

        $booking->update($updateData);
        $booking->refresh();

        return (new BookingResource($booking))->response();
    }
}
