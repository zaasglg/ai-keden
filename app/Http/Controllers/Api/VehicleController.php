<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class VehicleController extends Controller
{
    /**
     * Получить список транспортных средств пользователя
     * 
     * Возвращает все ТС, принадлежащие текущему авторизованному пользователю.
     */
    #[OA\Get(
        path: "/my-vehicles",
        summary: "Получить список моих ТС",
        description: "Возвращает все транспортные средства текущего пользователя",
        tags: ["Vehicles"],
        security: [["sanctum" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Список ТС пользователя",
                content: new OA\JsonContent(
                    type: "array",
                    items: new OA\Items(ref: "#/components/schemas/Vehicle")
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован"),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $user = request()->user();
        $vehicles = $user->vehicles;

        return VehicleResource::collection($vehicles);
    }

    /**
     * Добавить новое транспортное средство
     * 
     * Создает новое ТС для текущего пользователя.
     */
    #[OA\Post(
        path: "/vehicles",
        summary: "Добавить ТС",
        description: "Добавляет новое транспортное средство для текущего пользователя",
        tags: ["Vehicles"],
        security: [["sanctum" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            description: "Данные транспортного средства",
            content: new OA\MediaType(
                mediaType: "application/json",
                schema: new OA\Schema(
                    required: ["plate_number", "country", "type"],
                    properties: [
                        new OA\Property(
                            property: "plate_number",
                            type: "string",
                            description: "Государственный номер транспортного средства",
                            example: "01 KZ 777 AAA",
                            maxLength: 20
                        ),
                        new OA\Property(
                            property: "country",
                            type: "string",
                            description: "Код страны (2 символа, заглавные)",
                            example: "KZ",
                            minLength: 2,
                            maxLength: 2
                        ),
                        new OA\Property(
                            property: "type",
                            type: "string",
                            enum: ["car", "truck", "bus", "motorcycle"],
                            description: "Тип транспортного средства",
                            example: "car"
                        ),
                    ]
                ),
                example: [
                    "plate_number" => "01 KZ 777 AAA",
                    "country" => "KZ",
                    "type" => "car"
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "ТС успешно добавлено",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/Vehicle"
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован"),
            new OA\Response(
                response: 422,
                description: "Ошибка валидации",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string"),
                        new OA\Property(
                            property: "errors",
                            type: "object",
                            description: "Объект с ошибками валидации"
                        )
                    ]
                )
            ),
        ]
    )]
    public function store(StoreVehicleRequest $request): JsonResponse
    {
        $user = $request->user();

        // Normalize plate number (remove extra spaces)
        $plateNumber = preg_replace('/\s+/', ' ', strtoupper(trim($request->plate_number)));

        $vehicle = Vehicle::create([
            'id' => (string) Str::uuid(),
            'user_id' => (string) $user->id, // Convert to string for TEXT column
            'plate_number' => $plateNumber,
            'country' => strtoupper($request->country),
            'type' => $request->type,
        ]);

        return (new VehicleResource($vehicle))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Удалить транспортное средство
     * 
     * Удаляет ТС пользователя. Доступно только для владельца транспортного средства.
     */
    #[OA\Delete(
        path: "/vehicles/{id}",
        summary: "Удалить ТС",
        description: "Удаляет транспортное средство по ID. Доступно только для владельца ТС.",
        tags: ["Vehicles"],
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Уникальный идентификатор транспортного средства",
                schema: new OA\Schema(type: "string"),
                example: "550e8400-e29b-41d4-a716-446655440002"
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "ТС успешно удалено",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "message",
                            type: "string",
                            example: "Транспортное средство успешно удалено"
                        )
                    ],
                    example: [
                        "message" => "Транспортное средство успешно удалено"
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "ТС не найдено",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "message",
                            type: "string",
                            example: "Транспортное средство не найдено"
                        )
                    ],
                    example: [
                        "message" => "Транспортное средство не найдено"
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Доступ запрещен (ТС принадлежит другому пользователю)",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "message",
                            type: "string",
                            example: "У вас нет доступа к этому транспортному средству"
                        )
                    ],
                    example: [
                        "message" => "У вас нет доступа к этому транспортному средству"
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован"),
        ]
    )]
    public function destroy(string $id): JsonResponse
    {
        $user = request()->user();
        
        $vehicle = Vehicle::find($id);

        if (!$vehicle) {
            return response()->json([
                'message' => 'Транспортное средство не найдено',
            ], 404);
        }

        // Проверяем, что транспортное средство принадлежит текущему пользователю
        if ($vehicle->user_id !== (string) $user->id) {
            return response()->json([
                'message' => 'У вас нет доступа к этому транспортному средству',
            ], 403);
        }

        $vehicle->delete();

        return response()->json([
            'message' => 'Транспортное средство успешно удалено',
        ]);
    }
}
