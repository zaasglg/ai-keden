# Документация проекта AI Keden - Система управления очередями

## 📋 Оглавление

1. [Обзор проекта](#обзор-проекта)
2. [База данных](#база-данных)
3. [API Эндпоинты](#api-эндпоинты)
4. [Аутентификация](#аутентификация)
5. [Роли пользователей](#роли-пользователей)
6. [Конфигурация](#конфигурация)

---

## 🎯 Обзор проекта

**AI Keden** - это система управления очередями (E-navbat style) для Казахстана, построенная на Laravel с использованием SQLite.

### Технологический стек:
- **Backend**: Laravel 12
- **База данных**: SQLite
- **Аутентификация**: Laravel Sanctum
- **Документация API**: Swagger/OpenAPI (l5-swagger)
- **Timezone**: Asia/Almaty (UTC+5)

---

## 🗄️ База данных

### Таблицы

#### 1. **users** (существующая)
Стандартная таблица пользователей Laravel с дополнительными полями:
- `id` (INTEGER PRIMARY KEY)
- `name` (TEXT)
- `email` (TEXT, unique)
- `phone` (TEXT, unique, nullable)
- `password` (TEXT)
- `role` (TEXT) - Enum: 'driver', 'admin', 'inspector'
- `email_verified_at` (TIMESTAMP, nullable)
- `remember_token` (TEXT, nullable)
- `created_at` (TIMESTAMP)
- `updated_at` (TIMESTAMP)

#### 2. **locations** (Пограничные посты, СЦ, филиалы)
- `id` (TEXT PRIMARY KEY) - UUID
- `name` (TEXT NOT NULL) - Название локации
- `address` (TEXT, nullable) - Адрес
- `city` (TEXT, nullable) - Город
- `latitude` (REAL, nullable) - Широта
- `longitude` (REAL, nullable) - Долгота
- `start_time` (TEXT NOT NULL) - Время начала работы (формат: HH:mm)
- `end_time` (TEXT NOT NULL) - Время окончания работы (формат: HH:mm)
- `is_active` (INTEGER DEFAULT 1) - Активна ли локация (0 или 1)

**Индексы:**
- `idx_services_location_id` - на `services.location_id`

#### 3. **services** (Услуги для бронирования)
- `id` (TEXT PRIMARY KEY) - UUID
- `location_id` (TEXT NOT NULL) - FK → locations(id)
- `name_kz` (TEXT NOT NULL) - Название на казахском
- `name_ru` (TEXT NOT NULL) - Название на русском
- `price` (INTEGER DEFAULT 0) - Цена в тиын/центах (0 если бесплатно)
- `slot_duration_min` (INTEGER NOT NULL) - Длительность слота в минутах

**Ограничения:**
- `slot_duration_min > 0`
- FOREIGN KEY: `location_id` → `locations(id)` ON DELETE CASCADE

**Индексы:**
- `idx_services_location_id` - на `services.location_id`

#### 4. **vehicles** (Транспортные средства)
- `id` (TEXT PRIMARY KEY) - UUID
- `user_id` (TEXT NOT NULL) - FK → users(id)
- `plate_number` (TEXT NOT NULL) - Государственный номер (формат: 01 KZ 777 AAA)
- `country` (TEXT NOT NULL) - Код страны (2 символа, например: KZ, UZ)
- `type` (TEXT NOT NULL) - Тип ТС: 'car', 'truck', 'bus', 'motorcycle'

**Ограничения:**
- FOREIGN KEY: `user_id` → `users(id)` ON DELETE CASCADE

**Индексы:**
- `idx_vehicles_user_id` - на `vehicles.user_id`
- `idx_vehicles_plate_number` - на `vehicles.plate_number`

#### 5. **bookings** (Основная таблица очереди)
- `id` (TEXT PRIMARY KEY) - UUID
- `user_id` (TEXT NOT NULL) - FK → users(id)
- `location_id` (TEXT NOT NULL) - FK → locations(id)
- `service_id` (TEXT NOT NULL) - FK → services(id)
- `vehicle_id` (TEXT, nullable) - FK → vehicles(id) - опционально, если пользователь без ТС
- `slot_time` (TEXT NOT NULL) - Время слота в формате ISO 8601
- `status` (TEXT NOT NULL DEFAULT 'pending') - Статус бронирования
- `qr_token` (TEXT UNIQUE) - QR токен для сканирования (генерируется автоматически)
- `arrived_at` (TEXT, nullable) - Время прибытия пользователя (ISO 8601)
- `created_at` (TEXT DEFAULT datetime('now')) - Дата создания

**Статусы бронирования:**
- `pending` - Ожидает подтверждения
- `confirmed` - Подтверждено
- `active` - Пользователь прибыл (check-in)
- `completed` - Услуга выполнена
- `cancelled` - Отменено пользователем
- `no_show` - Пользователь не явился

**Ограничения:**
- FOREIGN KEY: `user_id` → `users(id)` ON DELETE CASCADE
- FOREIGN KEY: `location_id` → `locations(id)` ON DELETE CASCADE
- FOREIGN KEY: `service_id` → `services(id)` ON DELETE CASCADE
- FOREIGN KEY: `vehicle_id` → `vehicles(id)` ON DELETE SET NULL

**Индексы:**
- `idx_bookings_user_id` - на `bookings.user_id`
- `idx_bookings_location_id` - на `bookings.location_id`
- `idx_bookings_service_id` - на `bookings.service_id`
- `idx_bookings_status` - на `bookings.status`
- `idx_bookings_slot_time` - на `bookings.slot_time`
- `idx_bookings_qr_token` - на `bookings.qr_token` (UNIQUE)

---

## 🔌 API Эндпоинты

### Аутентификация

#### **POST /api/register** (Публичный)
Регистрация нового пользователя.

**Тело запроса:**
```json
{
  "name": "Иван Иванов",
  "phone": "+77001234567",
  "password": "password123",
  "role": "driver" // опционально: driver, admin, inspector
}
```

**Ответ (201):**
```json
{
  "message": "Пользователь успешно зарегистрирован",
  "user": { ... },
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

#### **POST /api/login** (Публичный)
Авторизация пользователя.

**Тело запроса:**
```json
{
  "phone": "+77001234567",
  "password": "password123"
}
```

**Ответ (200):**
```json
{
  "message": "Успешная авторизация",
  "user": { ... },
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

#### **POST /api/logout** (Требует auth)
Выход из системы.

#### **GET /api/user** (Требует auth)
Получить информацию о текущем пользователе.

---

### Управление транспортными средствами

#### **GET /api/my-vehicles** (Требует auth)
Получить список всех ТС текущего пользователя.

**Ответ (200):**
```json
[
  {
    "id": "550e8400-e29b-41d4-a716-446655440002",
    "user_id": "1",
    "plate_number": "01 KZ 777 AAA",
    "country": "KZ",
    "type": "car"
  }
]
```

#### **POST /api/vehicles** (Требует auth)
Добавить новое транспортное средство.

**Тело запроса:**
```json
{
  "plate_number": "01 KZ 777 AAA",
  "country": "KZ",
  "type": "car" // car, truck, bus, motorcycle
}
```

**Валидация:**
- `plate_number`: формат `01 KZ 777 AAA` (две цифры, код страны, три цифры, три буквы)
- `country`: 2 символа, заглавные
- `type`: один из: car, truck, bus, motorcycle

---

### Проверка доступности слотов

#### **GET /api/slots/availability** (Требует auth)
Получить список доступных временных слотов для услуги на указанную дату.

**Параметры запроса:**
- `service_id` (required) - ID услуги
- `date` (required) - Дата в формате Y-m-d (например: 2024-12-15)

**Пример:**
```
GET /api/slots/availability?service_id=550e8400-e29b-41d4-a716-446655440001&date=2024-12-15
```

**Ответ (200):**
```json
{
  "service_id": "550e8400-e29b-41d4-a716-446655440001",
  "date": "2024-12-15",
  "available_slots": ["09:00", "09:30", "10:00", "10:30", "11:00"],
  "total_slots": 18,
  "booked_slots": 3
}
```

**Логика:**
- Генерирует слоты на основе `start_time` и `end_time` локации
- Использует `slot_duration_min` из услуги для интервала между слотами
- Исключает уже забронированные слоты (статусы: cancelled, no_show не учитываются)

---

### Управление бронированиями

#### **GET /api/my-bookings** (Требует auth)
Получить список всех бронирований текущего пользователя.

**Параметры запроса (опциональные):**
- `status` - Фильтр по статусу (pending, confirmed, active, completed, cancelled, no_show)
- `date_from` - Фильтр с даты (Y-m-d)
- `date_to` - Фильтр до даты (Y-m-d)

**Примеры:**
```
GET /api/my-bookings
GET /api/my-bookings?status=active
GET /api/my-bookings?date_from=2024-12-01&date_to=2024-12-31
GET /api/my-bookings?status=pending&date_from=2024-12-15
```

**Ответ (200):**
```json
[
  {
    "id": "550e8400-e29b-41d4-a716-446655440003",
    "user_id": "1",
    "location_id": "...",
    "service_id": "...",
    "vehicle_id": "...",
    "slot_time": "2024-12-15T10:00:00+05:00",
    "status": "pending",
    "qr_token": "550e8400-e29b-41d4-a716-446655440004",
    "arrived_at": null,
    "created_at": "2024-12-10T14:30:00+05:00",
    "service": { ... },
    "location": { ... },
    "vehicle": { ... }
  }
]
```

#### **POST /api/bookings** (Требует auth)
Создать новое бронирование.

**Тело запроса:**
```json
{
  "service_id": "550e8400-e29b-41d4-a716-446655440001",
  "vehicle_id": "550e8400-e29b-41d4-a716-446655440002", // опционально
  "slot_time": "2024-12-15T10:00:00+05:00" // ISO 8601 формат
}
```

**Ответ (201):**
```json
{
  "id": "550e8400-e29b-41d4-a716-446655440003",
  "status": "pending",
  "qr_token": "550e8400-e29b-41d4-a716-446655440004",
  ...
}
```

**Ошибки:**
- **409 Conflict**: Слот уже занят
- **404**: Услуга или ТС не найдены

**Логика:**
- Использует транзакцию с блокировкой (`lockForUpdate`) для предотвращения конфликтов
- Автоматически генерирует уникальный `qr_token` при создании
- Проверяет, что ТС принадлежит пользователю (если указано)

#### **POST /api/bookings/{id}/cancel** (Требует auth)
Отменить бронирование.

**Параметры:**
- `id` (path) - ID бронирования

**Ответ (200):**
```json
{
  "id": "...",
  "status": "cancelled",
  ...
}
```

**Ограничения:**
- Бронирование должно принадлежать текущему пользователю
- Статус должен быть `pending` или `confirmed`
- До времени слота должно оставаться более 1 часа

**Ошибки:**
- **400**: Слишком поздно для отмены (менее 1 часа до времени слота)
- **403**: Нет доступа к этому бронированию
- **404**: Бронирование не найдено

---

### Операторские функции (Требует роль admin или inspector)

#### **GET /api/operator/scan** (Требует auth + роль operator/admin)
Сканировать QR код и получить информацию о бронировании.

**Параметры запроса:**
- `token` (required) - QR токен бронирования

**Пример:**
```
GET /api/operator/scan?token=550e8400-e29b-41d4-a716-446655440004
```

**Ответ (200):**
```json
{
  "id": "550e8400-e29b-41d4-a716-446655440003",
  "qr_token": "550e8400-e29b-41d4-a716-446655440004",
  "status": "pending",
  "user": {
    "id": "1",
    "name": "Иван Иванов",
    "phone": "+77001234567"
  },
  "vehicle": {
    "plate_number": "01 KZ 777 AAA",
    "country": "KZ",
    "type": "car"
  },
  "service": {
    "name_kz": "Кедендік бақылау",
    "name_ru": "Таможенный контроль"
  },
  "location": { ... },
  "slot_time": "2024-12-15T10:00:00+05:00"
}
```

**Ошибки:**
- **404**: Бронирование не найдено
- **403**: Доступ запрещен (требуется роль оператора или админа)

#### **POST /api/operator/process/{id}** (Требует auth + роль operator/admin)
Обработать бронирование (изменить статус).

**Параметры:**
- `id` (path) - ID бронирования

**Тело запроса:**
```json
{
  "action": "check_in" // check_in, complete, no_show
}
```

**Действия:**
- `check_in`: Пользователь прибыл
  - Статус → `active`
  - Записывается `arrived_at` (текущее время)
- `complete`: Услуга выполнена
  - Статус → `completed`
- `no_show`: Пользователь не явился
  - Статус → `no_show`

**Ответ (200):**
```json
{
  "id": "...",
  "status": "active",
  "arrived_at": "2024-12-15T10:05:00+05:00",
  ...
}
```

---

## 🔐 Аутентификация

### Laravel Sanctum

Все защищенные эндпоинты требуют Bearer токен в заголовке:

```
Authorization: Bearer {token}
```

Токен выдается при регистрации или авторизации и используется для всех последующих запросов.

---

## 👥 Роли пользователей

### Enum: UserRole

- **driver** (Водитель) - Обычный пользователь, может создавать бронирования
- **admin** (Админ) - Полный доступ, включая операторские функции
- **inspector** (Проверяющий на КПП) - Оператор, может сканировать QR и обрабатывать бронирования

### Middleware: EnsureOperatorRole

Проверяет, что пользователь имеет роль `admin` или `inspector`. Используется для операторских эндпоинтов.

---

## ⚙️ Конфигурация

### Timezone

Приложение настроено на **Asia/Almaty (UTC+5)**:
- `config/app.php`: `'timezone' => env('APP_TIMEZONE', 'Asia/Almaty')`
- Все даты и время работают в этом часовом поясе
- Carbon и PHP `date()` функции используют эту таймзону по умолчанию

### База данных

- **Драйвер**: SQLite
- **Файл**: `database/database.sqlite`
- **Внешние ключи**: Включены (`DB_FOREIGN_KEYS=true`)

### Особенности SQLite

- Все UUID хранятся как TEXT
- Даты хранятся как TEXT в формате ISO 8601
- Для фильтрации по датам используется `LIKE` вместо `DATE()`
- UNIQUE индексы создаются отдельно от колонок

---

## 📚 Модели Eloquent

### Booking
- Автоматическая генерация `qr_token` при создании (метод `booted()`)
- Связи: `user()`, `location()`, `service()`, `vehicle()`
- Casts: `slot_time`, `arrived_at`, `created_at` → datetime

### Location
- Связи: `services()`, `bookings()`
- Casts: `latitude`, `longitude` → float, `is_active` → boolean

### Service
- Связи: `location()`, `bookings()`
- Casts: `price`, `slot_duration_min` → integer

### Vehicle
- Связи: `user()`, `bookings()`
- Валидация формата номера: `01 KZ 777 AAA`

### User
- Связи: `vehicles()`, `bookings()`
- Casts: `role` → UserRole enum

---

## 🛡️ Политики безопасности

### BookingPolicy

- `update()`: Пользователь может отменять только свои бронирования
- `view()`: Пользователь может просматривать свои бронирования или админы/инспекторы могут просматривать любые

Зарегистрирована в `AuthServiceProvider`.

---

## 📖 Swagger документация

Доступна по адресу: **`/api/documentation`**

Все эндпоинты документированы с:
- Описаниями на русском языке
- Примерами запросов и ответов
- Схемами валидации
- Кодами ошибок
- Информацией об аутентификации

---

## 🚀 Запуск проекта

### Миграции

```bash
php artisan migrate
```

### Генерация Swagger документации

```bash
php artisan l5-swagger:generate
```

### Запуск сервера

```bash
php artisan serve
```

---

## 📝 Примечания

1. **QR токен** генерируется автоматически при создании бронирования и является уникальным
2. **Отмена бронирования** возможна только если до времени слота осталось более 1 часа
3. **Статусы `cancelled` и `no_show`** не учитываются при проверке доступности слотов
4. **Все даты** хранятся и обрабатываются в таймзоне Asia/Almaty
5. **Внешние ключи** используют CASCADE для удаления связанных записей (кроме `vehicle_id` в bookings - SET NULL)

---

## 📞 Поддержка

Для вопросов и предложений обращайтесь к разработчику проекта.

---

## 📋 Полный список API маршрутов

### Публичные маршруты
- `POST /api/register` - Регистрация
- `POST /api/login` - Авторизация

### Защищенные маршруты (требуют auth:sanctum)
- `POST /api/logout` - Выход
- `GET /api/user` - Информация о пользователе
- `GET /api/slots/availability` - Проверка доступности слотов
- `GET /api/my-bookings` - Список моих бронирований
- `POST /api/bookings` - Создать бронирование
- `POST /api/bookings/{id}/cancel` - Отменить бронирование
- `GET /api/my-vehicles` - Список моих ТС
- `POST /api/vehicles` - Добавить ТС

### Операторские маршруты (требуют auth:sanctum + роль admin/inspector)
- `GET /api/operator/scan` - Сканировать QR код
- `POST /api/operator/process/{id}` - Обработать бронирование

### Swagger документация
- `GET /api/documentation` - Swagger UI

**Всего маршрутов**: 14

---

## 📊 Схема базы данных

```
users (id, name, email, phone, password, role, ...)
  │
  ├── vehicles (id, user_id, plate_number, country, type)
  │     │
  │     └── bookings (id, vehicle_id, ...)
  │
  └── bookings (id, user_id, location_id, service_id, vehicle_id, 
                slot_time, status, qr_token, arrived_at, ...)

locations (id, name, address, city, latitude, longitude, 
           start_time, end_time, is_active)
  │
  ├── services (id, location_id, name_kz, name_ru, price, slot_duration_min)
  │     │
  │     └── bookings (id, service_id, ...)
  │
  └── bookings (id, location_id, ...)
```

---

**Версия документации**: 1.0  
**Дата обновления**: 2024-12-11

