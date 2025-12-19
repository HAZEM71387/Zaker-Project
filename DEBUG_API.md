# Debug API - View Requests and Errors

## The Problem
Terminal output (echo) might not appear in HTTP requests due to output buffering. But all requests ARE being logged!

## Solution: View Logs in Real-Time

### Method 1: Watch Laravel Logs (Recommended)

Open a **second terminal** and run:

```bash
# Windows PowerShell
Get-Content storage\logs\laravel.log -Tail 50 -Wait
```

This will show all log messages in real-time, including:
- `[AI Model Request]` messages
- `[Chat Message]` messages  
- All errors

### Method 2: Check Log File Manually

```bash
# View last 100 lines
Get-Content storage\logs\laravel.log -Tail 100

# Or open the file
notepad storage\logs\laravel.log
```

## What to Look For in Logs

Search for these log entries:
- `"AI Model Request"` - Shows when a request is made
- `"Chat Message Received"` - Shows when a message is received
- `"AI Model Response Success"` - Shows successful responses
- `"ERROR"` - Shows any errors

## Test the API

1. **Make sure Laravel is running:**
   ```bash
   php artisan serve
   ```

2. **In another terminal, watch logs:**
   ```bash
   Get-Content storage\logs\laravel.log -Tail 50 -Wait
   ```

3. **Make a request:**
   ```bash
   POST http://127.0.0.1:8000/api/chats/1/messages
   Content-Type: application/json
   
   {
     "role": "user",
     "content": "test",
     "model_number": 1
   }
   ```

4. **Watch the log terminal** - you should see entries appear!

## Verify MODEL_1_URL is Set

```bash
php artisan config:show services.ai_models.model_1_url
```

If it shows `null`, add to `.env`:
```env
MODEL_1_URL=https://denisha-unsnouted-pseudoangelically.ngrok-free.dev/generate_qa
```

Then:
```bash
php artisan config:clear
```

## Common Issues

1. **No logs appearing**: Make sure Laravel server is running
2. **"Model 1 URL is not configured"**: Add MODEL_1_URL to .env
3. **Connection errors**: Check ngrok is running on remote PC

