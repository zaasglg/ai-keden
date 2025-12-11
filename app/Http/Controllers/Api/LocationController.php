<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class LocationController extends Controller
{
    /**
     * Получить список локаций
     * 
     * Возвращает все активные локации. Можно получить с услугами через параметр with_services.
     */
    #[OA\Get(
        path: "/locations",
        summary: "Получить список локаций",
        description: "Возвращает список всех локаций. По умолчанию возвращаются только активные локации. Можно включить услуги через параметр with_services.",
        tags: ["Locations"],
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "with_services",
                in: "query",
                required: false,
                description: "Включить услуги в ответ (true/false)",
                schema: new OA\Schema(type: "boolean"),
                example: true
            ),
            new OA\Parameter(
                name: "include_inactive",
                in: "query",
                required: false,
                description: "Включить неактивные локации (true/false)",
                schema: new OA\Schema(type: "boolean"),
                example: false
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Список локаций",
                content: new OA\JsonContent(
                    type: "array",
                    items: new OA\Items(ref: "#/components/schemas/Location")
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован"),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $query = Location::query();

        // По умолчанию показываем только активные локации
        if (!request()->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        // Загружаем услуги, если запрошено
        if (request()->boolean('with_services')) {
            $query->with('services');
        }

        $locations = $query->orderBy('name')->get();

        return LocationResource::collection($locations);
    }

    /**
     * Получить конкретную локацию по ID
     * 
     * Возвращает детальную информацию о локации с услугами.
     */
    #[OA\Get(
        path: "/locations/{id}",
        summary: "Получить локацию по ID",
        description: "Возвращает детальную информацию о локации по её уникальному идентификатору, включая услуги.",
        tags: ["Locations"],
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Уникальный идентификатор локации",
                schema: new OA\Schema(type: "string"),
                example: "550e8400-e29b-41d4-a716-446655440000"
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Информация о локации",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/Location"
                )
            ),
            new OA\Response(
                response: 404,
                description: "Локация не найдена",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "message",
                            type: "string",
                            example: "Локация не найдена"
                        )
                    ],
                    example: [
                        "message" => "Локация не найдена"
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован"),
        ]
    )]
    public function show(string $id): LocationResource|JsonResponse
    {
        $location = Location::with('services')->find($id);

        if (!$location) {
            return response()->json([
                'message' => 'Локация не найдена',
            ], 404);
        }

        return new LocationResource($location);
    }
}

