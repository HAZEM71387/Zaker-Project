# Testing the API Endpoint

## Quick Test Steps

### 1. Make sure Laravel server is running

```bash
php artisan serve
```

You should see:

```
Laravel development server started: http://127.0.0.1:8000
```

### 2. Test the endpoint with curl or Postman

**URL:** `POST http://127.0.0.1:8000/api/chats/1/messages`

**Headers:**

```
Content-Type: application/json
```

**Body:**

```json
{
    "role": "user",
    "content": "test message",
    "model_number": 1
}
```

### 3. Check Terminal Output

When you make the request, you should see output in the terminal where `php artisan serve` is running.

### 4. Check Laravel Logs

If terminal output doesn't work, check the log file:

```bash
# Windows PowerShell
Get-Content storage\logs\laravel.log -Tail 50 -Wait
```

## Common Issues

1. **No output in terminal**: Output buffering might be enabled. Check logs instead.
2. **API doesn't respond**: Make sure Laravel server is running
3. **Connection error**: Check if MODEL_1_URL is in .env file
