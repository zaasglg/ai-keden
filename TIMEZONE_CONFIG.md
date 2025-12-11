# Timezone Configuration

## Step 1: Timezone Configuration

The application timezone has been configured to `Asia/Almaty` (UTC+5) for Kazakhstan.

### Changes Made:

1. **config/app.php**: 
   - Changed `'timezone' => 'UTC'` to `'timezone' => env('APP_TIMEZONE', 'Asia/Almaty')`
   - This allows overriding via `.env` file if needed

2. **app/Providers/AppServiceProvider.php**:
   - Added `date_default_timezone_set(config('app.timezone'))` in the `boot()` method
   - This ensures all PHP `date()` functions use the correct timezone
   - Carbon instances automatically use the timezone from `config('app.timezone')`

### How It Works:

- All `Carbon::now()`, `now()`, and `Carbon::parse()` instances will use `Asia/Almaty` timezone by default
- All `date()` PHP functions will use `Asia/Almaty` timezone
- Database timestamps are stored in ISO 8601 format and converted to/from the application timezone automatically

### Usage:

```php
// All these will use Asia/Almaty timezone
$now = now(); // Carbon instance in Asia/Almaty
$carbon = Carbon::now(); // Carbon instance in Asia/Almaty
$date = date('Y-m-d H:i:s'); // PHP date in Asia/Almaty
```

### Environment Variable (Optional):

You can override the timezone in your `.env` file:
```
APP_TIMEZONE=Asia/Almaty
```

