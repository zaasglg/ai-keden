<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class ServiceController extends Controller
{
    /**
     * Получить список услуг
     * 
     * Возвращает все услуги. Можно отфильтровать по location_id через query параметр.
     */
    #[OA\Get(
        path: "/services",
        summary: "Получить список услуг",
        description: "Возвращает список всех услуг. Можно отфильтровать по ID локации через query параметр location_id.",
        tags: ["Services"],
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "location_id",
                in: "query",
                required: false,
                description: "ID локации для фильтрации услуг",
                schema: new OA\Schema(type: "string"),
                example: "550e8400-e29b-41d4-a716-446655440000"
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Список услуг",
                content: new OA\JsonContent(
                    type: "array",
                    items: new OA\Items(ref: "#/components/schemas/Service")
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован"),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $query = Service::query();

        // Фильтр по location_id, если передан
        if (request()->has('location_id')) {
            $query->where('location_id', request('location_id'));
        }

        $services = $query->with('location')->get();

        return ServiceResource::collection($services);
    }

    /**
     * Получить конкретную услугу по ID
     * 
     * Возвращает детальную информацию об услуге.
     */
    #[OA\Get(
        path: "/services/{id}",
        summary: "Получить услугу по ID",
        description: "Возвращает детальную информацию об услуге по её уникальному идентификатору.",
        tags: ["Services"],
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Уникальный идентификатор услуги",
                schema: new OA\Schema(type: "string"),
                example: "550e8400-e29b-41d4-a716-446655440001"
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Информация об услуге",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/Service"
                )
            ),
            new OA\Response(
                response: 404,
                description: "Услуга не найдена",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "message",
                            type: "string",
                            example: "Услуга не найдена"
                        )
                    ],
                    example: [
                        "message" => "Услуга не найдена"
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован"),
        ]
    )]
    public function show(string $id): ServiceResource|JsonResponse
    {
        $service = Service::with('location')->find($id);

        if (!$service) {
            return response()->json([
                'message' => 'Услуга не найдена',
            ], 404);
        }

        return new ServiceResource($service);
    }
}

