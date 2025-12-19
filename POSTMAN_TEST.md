# Postman Test Guide for /api/chats/1/messages

## Correct Request Format

### URL
```
POST http://127.0.0.1:8000/api/chats/1/messages
```

**Important:** Use `127.0.0.1` or `localhost`, NOT `172.0.0.1`

### Headers
```
Content-Type: application/json
Accept: application/json
```

### Body (raw JSON)
```json
{
  "role": "user",
  "content": "artificial intelligence",
  "model_number": 1
}
```

## Common Errors and Solutions

### Error 1: 404 Not Found
**Problem:** Chat with ID 1 doesn't exist

**Solution:**
1. First create a chat:
   ```
   POST http://127.0.0.1:8000/api/chats
   Body: {"text": "Test Chat"}
   ```
2. Use the returned chat ID in your request

### Error 2: 422 Validation Error
**Problem:** Missing or invalid `role` field

**Solution:** Make sure `role` is exactly one of: `"user"`, `"assistant"`, or `"system"`

### Error 3: 500 Internal Server Error
**Problem:** Code error or database issue

**Solution:**
1. Check `storage/logs/laravel.log` for details
2. Verify MODEL_1_URL is in `.env`:
   ```env
   MODEL_1_URL=https://denisha-unsnouted-pseudoangelically.ngrok-free.dev/generate_qa
   ```
3. Run: `php artisan config:clear`

### Error 4: Connection Error / Timeout
**Problem:** Cannot reach ngrok endpoint

**Solution:**
1. Verify ngrok is running on remote PC
2. Test ngrok URL directly in Postman:
   ```
   POST https://denisha-unsnouted-pseudoangelically.ngrok-free.dev/generate_qa
   Body: {"context": "test"}
   ```
3. If ngrok URL changed, update `.env` and run `php artisan config:clear`

## Step-by-Step Test

### Step 1: Verify Laravel is Running
```bash
php artisan serve
```
Should show: `Laravel development server started: http://127.0.0.1:8000`

### Step 2: Check Chat Exists
```
GET http://127.0.0.1:8000/api/chats
```

### Step 3: Make the Request
```
POST http://127.0.0.1:8000/api/chats/1/messages
Content-Type: application/json

{
  "role": "user",
  "content": "artificial intelligence",
  "model_number": 1
}
```

### Step 4: Watch Logs
In another terminal:
```bash
Get-Content storage\logs\laravel.log -Tail 50 -Wait
```

You should see:
- `[Chat Message] New user message received`
- `[AI Model Request] Model: 1`
- `[AI Model Response] Status: SUCCESS`

## Expected Response

```json
{
  "message": "Message added",
  "data": {
    "id": 1,
    "role": "user",
    "content": "artificial intelligence",
    "image_url": null,
    "date": "2025-11-30T..."
  },
  "assistant_message": {
    "id": 2,
    "role": "assistant",
    "content": "Q: ... A: ...",
    "image_url": null,
    "date": "2025-11-30T..."
  },
  "model_used": 1
}
```

## Still Not Working?

1. **Check the exact error message** in Postman response
2. **Check logs:** `storage/logs/laravel.log`
3. **Verify MODEL_1_URL:** `php artisan config:show services.ai_models.model_1_url`
4. **Test ngrok directly** in Postman to ensure it's working

