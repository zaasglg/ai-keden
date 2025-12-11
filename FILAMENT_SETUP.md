# Filament Admin Panel Setup Guide

## ✅ Установка завершена

### Шаг 1: Установка Filament
```bash
composer require filament/filament --no-audit -W
php artisan filament:install --panels
```

**Результат:**
- ✅ Filament v4.3.1 установлен
- ✅ Admin панель создана по адресу `/admin`
- ✅ AdminPanelProvider зарегистрирован

---

## 🔐 Шаг 2: Авторизация

### Модель User обновлена

Модель `User` теперь реализует интерфейс `FilamentUser`:

```php
class User extends Authenticatable implements FilamentUser
{
    public function canAccessPanel(Panel $panel): bool
    {
        // Только admin и inspector могут получить доступ
        return in_array($this->role->value, ['admin', 'inspector']);
    }
}
```

**Доступ к панели:**
- ✅ `admin` - полный доступ
- ✅ `inspector` - полный доступ
- ❌ `driver` - доступ запрещен

**Тестовые пользователи для входа:**
- Email: `admin@keden.kz` / Пароль: `password`
- Email: `inspector@keden.kz` / Пароль: `password`

---

## 📊 Шаг 3: Ресурсы (Resources)

### 1. BookingResource (Бронирования)

**Таблица:**
- ✅ `slot_time` - сортируемая, формат даты с timezone
- ✅ `user.phone` - поиск по телефону пользователя
- ✅ `vehicle.plate_number` - поиск по номеру ТС
- ✅ `status` - Badge с цветами:
  - `confirmed` = success (зеленый)
  - `pending` = warning (желтый)
  - `cancelled` = danger (красный)
  - `completed` = info (синий)
  - `active` = primary
  - `no_show` = gray
- ✅ `qr_token` - копируемое поле

**Фильтры:**
- ✅ По статусу
- ✅ По локации
- ✅ По дате (date_from, date_to)

**Действия:**
- ✅ View (просмотр)
- ✅ Edit (редактирование статуса)

**Иконка:** `Heroicon::OutlinedCalendar`

---

### 2. LocationResource (Локации)

**Таблица:**
- ✅ Name (название)
- ✅ City (город)
- ✅ Active (Toggle - активна/неактивна)
- ✅ Working Hours (часы работы: start_time - end_time)

**Форма:**
- ✅ Секция "Основная информация": name, address, city, start_time, end_time, is_active
- ✅ Секция "Координаты": latitude, longitude

**Иконка:** `Heroicon::OutlinedMapPin`

---

### 3. ServiceResource (Услуги)

**Таблица:**
- ✅ Name (KZ/RU) - название на казахском и русском
- ✅ Price (KZT формат) - отображается как "Бесплатно" или "X.XX ₸"
- ✅ Duration (длительность в минутах)

**Форма:**
- ✅ Input для name_kz и name_ru
- ✅ Integer input для price (в тиын)
- ✅ Select для Location (с поиском)

**Иконка:** `Heroicon::OutlinedWrenchScrewdriver`

---

### 4. UserResource (Пользователи)

**Таблица:**
- ✅ Name (имя)
- ✅ Phone (телефон)
- ✅ Role (Badge с цветами):
  - `admin` = danger (красный)
  - `inspector` = warning (желтый)
  - `driver` = info (синий)

**Форма:**
- ✅ Редактирование ролей (driver, admin, inspector)
- ✅ Пароль хешируется автоматически при создании/обновлении

**Иконка:** `Heroicon::OutlinedUsers`

---

## 📈 Шаг 4: Dashboard Widget

### StatsOverview Widget

**Статистика:**
1. **Бронирований сегодня** - количество бронирований на сегодняшний день
2. **Активные очереди** - бронирования со статусами: pending, confirmed, active
3. **Выручка** - сумма завершенных бронирований за сегодня (в тенге)

**Иконки:**
- Calendar для бронирований
- Clock для активных очередей
- Currency Dollar для выручки

---

## ⚙️ Конфигурация

### Timezone
- ✅ Панель настроена на `Asia/Almaty`
- ✅ Все даты отображаются в этом часовом поясе
- ✅ DateTimePicker использует timezone автоматически

### UUID Support
- ✅ Все модели с UUID правильно настроены (`$incrementing = false`, `$keyType = 'string'`)
- ✅ Filament автоматически работает с UUID через relationships

---

## 🚀 Доступ к панели

**URL:** `http://your-domain/admin`

**Вход:**
1. Используйте email и пароль пользователя с ролью `admin` или `inspector`
2. После входа вы увидите Dashboard с виджетом статистики
3. В боковом меню доступны все ресурсы

---

## 📝 Примечания

1. **QR токен** генерируется автоматически при создании бронирования через `booted()` метод модели
2. **Пароли** хешируются автоматически в UserResource
3. **Фильтры по дате** используют `LIKE` для SQLite совместимости
4. **Все тексты** на русском языке для удобства

---

## 🎨 Навигация

Боковое меню содержит:
- 📅 Бронирования
- 📍 Локации
- 🔧 Услуги
- 👥 Пользователи

Все ресурсы имеют соответствующие иконки Heroicons.

---

**Версия:** Filament v4.3.1  
**Дата:** 2024-12-11

