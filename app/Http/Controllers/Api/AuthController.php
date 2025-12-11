<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "AI Keden API",
    description: "API для приложения AI Keden"
)]
#[OA\Server(
    url: "/api",
    description: "API Server"
)]
#[OA\SecurityScheme(
    securityScheme: "sanctum",
    type: "http",
    scheme: "bearer",
    bearerFormat: "JWT"
)]
class AuthController extends Controller
{
    /**
     * Регистрация нового пользователя
     * 
     * Создает новую учетную запись пользователя в системе. После успешной регистрации
     * возвращается токен доступа, который необходимо использовать для аутентификации
     * в последующих запросах.
     * 
     * **Требования к данным:**
     * - Имя: обязательное поле, строка до 255 символов
     * - Телефон: обязательное поле, должен быть уникальным в системе
     * - Email: опциональное поле, должен быть валидным email адресом и уникальным в системе
     * - Пароль: обязательное поле, минимум 8 символов
     * - Роль: опциональное поле, по умолчанию 'driver'. Доступные значения: driver, admin, inspector
     */
    #[OA\Post(
        path: "/register",
        summary: "Регистрация нового пользователя",
        description: "Создает новую учетную запись пользователя. Возвращает данные пользователя и токен доступа для последующей аутентификации.",
        tags: ["Auth"],
        requestBody: new OA\RequestBody(
            required: true,
            description: "Данные для регистрации нового пользователя",
            content: new OA\MediaType(
                mediaType: "application/json",
                schema: new OA\Schema(
                    required: ["name", "phone", "password"],
                    properties: [
                        new OA\Property(
                            property: "name",
                            type: "string",
                            description: "Полное имя пользователя",
                            example: "Иван Иванов",
                            maxLength: 255
                        ),
                        new OA\Property(
                            property: "phone",
                            type: "string",
                            description: "Номер телефона пользователя (должен быть уникальным)",
                            example: "+77001234567"
                        ),
                        new OA\Property(
                            property: "email",
                            type: "string",
                            format: "email",
                            description: "Email адрес пользователя (опционально, должен быть уникальным)",
                            example: "user@example.com",
                            nullable: true
                        ),
                        new OA\Property(
                            property: "password",
                            type: "string",
                            format: "password",
                            description: "Пароль пользователя (минимум 8 символов)",
                            example: "password123",
                            minLength: 8
                        ),
                        new OA\Property(
                            property: "role",
                            type: "string",
                            enum: ["driver", "admin", "inspector"],
                            description: "Роль пользователя: driver (водитель), admin (админ), inspector (проверяющий на КПП). По умолчанию: driver",
                            example: "driver",
                            nullable: true
                        )
                    ]
                ),
                example: [
                    "name" => "Иван Иванов",
                    "phone" => "+77001234567",
                    "email" => "ivan@example.com",
                    "password" => "password123",
                    "role" => "driver"
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Пользователь успешно зарегистрирован",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "message",
                            type: "string",
                            example: "Пользователь успешно зарегистрирован"
                        ),
                        new OA\Property(
                            property: "user",
                            ref: "#/components/schemas/User",
                            description: "Данные созданного пользователя"
                        ),
                        new OA\Property(
                            property: "token",
                            type: "string",
                            description: "Токен доступа для аутентификации (используйте в заголовке Authorization: Bearer {token})",
                            example: "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                        )
                    ],
                    example: [
                        "message" => "Пользователь успешно зарегистрирован",
                        "user" => [
                            "id" => 1,
                            "name" => "Иван Иванов",
                            "phone" => "+77001234567",
                            "email" => "ivan@example.com",
                            "role" => "driver",
                            "created_at" => "2024-01-01T00:00:00.000000Z",
                            "updated_at" => "2024-01-01T00:00:00.000000Z"
                        ],
                        "token" => "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Ошибка валидации данных",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "message",
                            type: "string",
                            example: "The given data was invalid."
                        ),
                        new OA\Property(
                            property: "errors",
                            type: "object",
                            description: "Объект с ошибками валидации по полям",
                            properties: [
                                new OA\Property(
                                    property: "name",
                                    type: "array",
                                    items: new OA\Items(type: "string"),
                                    example: ["The name field is required."]
                                ),
                                new OA\Property(
                                    property: "phone",
                                    type: "array",
                                    items: new OA\Items(type: "string"),
                                    example: ["The phone has already been taken."]
                                ),
                                new OA\Property(
                                    property: "email",
                                    type: "array",
                                    items: new OA\Items(type: "string"),
                                    example: ["The email has already been taken."]
                                ),
                                new OA\Property(
                                    property: "password",
                                    type: "array",
                                    items: new OA\Items(type: "string"),
                                    example: ["The password must be at least 8 characters."]
                                )
                            ]
                        )
                    ],
                    example: [
                        "message" => "The given data was invalid.",
                        "errors" => [
                            "phone" => ["The phone has already been taken."],
                            "email" => ["The email has already been taken."],
                            "password" => ["The password must be at least 8 characters."]
                        ]
                    ]
                )
            )
        ]
    )]
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone',
            'email' => 'nullable|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'nullable|string|in:driver,admin,inspector',
        ]);

        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role ? UserRole::from($request->role) : UserRole::DRIVER,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Пользователь успешно зарегистрирован',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    /**
     * Авторизация пользователя по номеру телефона
     * 
     * Аутентифицирует пользователя по номеру телефона и паролю. При успешной авторизации
     * возвращается токен доступа, который необходимо использовать для доступа к защищенным
     * эндпоинтам API.
     * 
     * **Процесс авторизации:**
     * 1. Проверяется наличие пользователя с указанным номером телефона
     * 2. Проверяется соответствие пароля
     * 3. При успешной проверке создается и возвращается токен доступа
     * 
     * **Использование токена:**
     * После получения токена, добавьте его в заголовок запроса:
     * `Authorization: Bearer {token}`
     */
    #[OA\Post(
        path: "/login",
        summary: "Авторизация пользователя",
        description: "Аутентифицирует пользователя по номеру телефона и паролю. Возвращает токен доступа для последующих запросов.",
        tags: ["Auth"],
        requestBody: new OA\RequestBody(
            required: true,
            description: "Учетные данные пользователя",
            content: new OA\MediaType(
                mediaType: "application/json",
                schema: new OA\Schema(
                    required: ["phone", "password"],
                    properties: [
                        new OA\Property(
                            property: "phone",
                            type: "string",
                            description: "Номер телефона пользователя",
                            example: "+77001234567"
                        ),
                        new OA\Property(
                            property: "password",
                            type: "string",
                            format: "password",
                            description: "Пароль пользователя",
                            example: "password123"
                        )
                    ]
                ),
                example: [
                    "phone" => "+77001234567",
                    "password" => "password123"
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Успешная авторизация",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "message",
                            type: "string",
                            example: "Успешная авторизация"
                        ),
                        new OA\Property(
                            property: "user",
                            ref: "#/components/schemas/User",
                            description: "Данные авторизованного пользователя"
                        ),
                        new OA\Property(
                            property: "token",
                            type: "string",
                            description: "Токен доступа для аутентификации (используйте в заголовке Authorization: Bearer {token})",
                            example: "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                        )
                    ],
                    example: [
                        "message" => "Успешная авторизация",
                        "user" => [
                            "id" => 1,
                            "name" => "Иван Иванов",
                            "phone" => "+77001234567",
                            "email" => null,
                            "created_at" => "2024-01-01T00:00:00.000000Z",
                            "updated_at" => "2024-01-01T00:00:00.000000Z"
                        ],
                        "token" => "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Неверные учетные данные или ошибка валидации",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "message",
                            type: "string",
                            example: "The given data was invalid."
                        ),
                        new OA\Property(
                            property: "errors",
                            type: "object",
                            description: "Объект с ошибками валидации",
                            properties: [
                                new OA\Property(
                                    property: "phone",
                                    type: "array",
                                    items: new OA\Items(type: "string"),
                                    description: "Ошибки связанные с номером телефона или паролем",
                                    example: ["Неверный номер телефона или пароль."]
                                )
                            ]
                        )
                    ],
                    example: [
                        "message" => "The given data was invalid.",
                        "errors" => [
                            "phone" => ["Неверный номер телефона или пароль."]
                        ]
                    ]
                )
            )
        ]
    )]
    public function login(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('phone', $request->phone)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'phone' => ['Неверный номер телефона или пароль.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Успешная авторизация',
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * Выход пользователя
     */
    #[OA\Post(
        path: "/logout",
        summary: "Выход пользователя",
        tags: ["Auth"],
        security: [["sanctum" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Успешный выход из системы",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Успешный выход из системы")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован")
        ]
    )]
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Успешный выход из системы',
        ]);
    }

    /**
     * Получить информацию о текущем пользователе
     */
    #[OA\Get(
        path: "/user",
        summary: "Получить информацию о текущем пользователе",
        tags: ["Auth"],
        security: [["sanctum" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Информация о пользователе",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "user", ref: "#/components/schemas/User")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Не авторизован")
        ]
    )]
    public function user(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }
}
