# Diagnose API Endpoint Error

## What Error Are You Getting in Postman?

Please check what error message Postman shows. Common errors:

### 1. 404 Not Found

-   **Cause:** Chat ID 1 doesn't exist
-   **Fix:** Create a chat first: `POST /api/chats` with `{"text": "test"}`

### 2. 422 Validation Error

-   **Cause:** Missing required fields
-   **Required:** `role` must be "user", "assistant", or "system"
-   **Fix:** Make sure your JSON has: `{"role": "user", "content": "..."}`

### 3. 500 Internal Server Error

-   **Cause:** Database or code error
-   **Fix:** Check `storage/logs/laravel.log` for details

### 4. Connection Timeout

-   **Cause:** ngrok not responding
-   **Fix:** Verify ngrok is running on remote PC

## Test Steps

### Step 1: Verify Chat Exists

```bash
GET http://127.0.0.1:8000/api/chats
```

### Step 2: Create Chat if Needed

```bash
POST http://127.0.0.1:8000/api/chats
Content-Type: application/json

{
  "text": "Test Chat"
}
```

### Step 3: Test the Endpoint

```bash
POST http://127.0.0.1:8000/api/chats/1/messages
Content-Type: application/json

{
  "role": "user",
  "content": "artificial intelligence",
  "model_number": 1
}
```

## Check Logs

Watch logs in real-time:

```bash
Get-Content storage\logs\laravel.log -Tail 50 -Wait
```

Then make the request and see what appears in the logs.
